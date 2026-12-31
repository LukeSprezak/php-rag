<?php

declare(strict_types=1);

namespace App\Knowledge\Application\UseCase\Command\IndexDocument;

use App\Knowledge\Application\Service\ChunkStore;
use App\Knowledge\Domain\Exception\PdfExtractionFailedException;
use App\Knowledge\Domain\Model\Document;
use App\Knowledge\Domain\Repository\DocumentRepositoryInterface;
use App\Knowledge\Domain\Service\DocumentStorage;
use App\Knowledge\Domain\Service\InjectionDetector;
use App\Knowledge\Domain\Service\PdfTextExtractor;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\AI\Store\Document\Metadata;
use Symfony\AI\Store\Document\TextDocument;
use Symfony\AI\Store\Document\Transformer\TextSplitTransformer;
use Symfony\AI\Store\Document\VectorDocumentInterface;
use Symfony\AI\Store\Document\VectorizerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler]
final readonly class IndexDocumentCommandHandler
{
    private const int CHUNK_SIZE = 1000;
    private const int CHUNK_OVERLAP = 200;
    private const int EMBEDDING_BATCH_SIZE = 50;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private DocumentRepositoryInterface $documents,
        private DocumentStorage $storage,
        private PdfTextExtractor $extractor,
        private InjectionDetector $injectionDetector,
        #[Autowire(service: 'ai.vectorizer.default')]
        private VectorizerInterface $vectorizer,
        private ChunkStore $chunks,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(IndexDocumentCommand $command): void
    {
        $document = $this->documents->find($command->documentId);

        if (null === $document) {
            $this->logger->warning('Document to index not found', ['document_id' => $command->documentId->toRfc4122()]);

            return;
        }

        $document->startProcessing();
        $this->documents->save($document);

        try {
            $pages = $this->extractor->extract($this->storage->path($document->id));
        } catch (PdfExtractionFailedException $exception) {
            $document->markFailed($exception->getMessage());
            $this->documents->save($document);

            $this->logger->error('PDF extraction failed: '.($exception->getPrevious() ?? $exception)->getMessage(), ['document_id' => $document->id->toRfc4122()]);

            return;
        }

        foreach ($pages as $page => $text) {
            if (null !== $quote = $this->injectionDetector->detect($text)) {
                $this->reject($command->documentId, "Page $page contains an instruction for the model: \"$quote\"");

                return;
            }
        }

        $chunks = $this->embed($document, $pages);

        $this->entityManager->wrapInTransaction(function () use ($command, $chunks): void {
            $document = $this->documents->findForUpdate($command->documentId);

            // Deleted while it was being indexed.
            if (null === $document) {
                return;
            }

            $this->chunks->replace($document->id, $chunks);
            $document->markReady();
            $this->documents->save($document);
        });
    }

    /**
     * Removes the chunks of the previous indexing, so a rejected document is not searched.
     */
    private function reject(Uuid $documentId, string $reason): void
    {
        $this->entityManager->wrapInTransaction(function () use ($documentId, $reason): void {
            $document = $this->documents->findForUpdate($documentId);

            // Deleted while it was being indexed.
            if (null === $document) {
                return;
            }

            $this->chunks->remove($documentId);
            $document->markFailed($reason);
            $this->documents->save($document);
        });
    }

    /**
     * @param non-empty-array<int, string> $pages
     *
     * @return list<VectorDocumentInterface>
     */
    private function embed(Document $document, array $pages): array
    {
        $texts = [];

        foreach ($pages as $page => $text) {
            $texts[] = new TextDocument(Uuid::v7()->toRfc4122(), $text, new Metadata([
                'document_id' => $document->id->toRfc4122(),
                'filename' => $document->filename,
                'page' => $page,
            ]));
        }

        $splitter = new TextSplitTransformer(self::CHUNK_SIZE, self::CHUNK_OVERLAP);
        $chunks = [];

        foreach (array_chunk(iterator_to_array($splitter->transform($texts), false), self::EMBEDDING_BATCH_SIZE) as $batch) {
            array_push($chunks, ...$this->vectorizer->vectorize($batch));
        }

        return $chunks;
    }
}
