<?php

declare(strict_types=1);

namespace App\Tests\Integration\Knowledge;

use App\Knowledge\Application\Service\ChunkStore;
use App\Knowledge\Application\UseCase\Command\IndexDocument\IndexDocumentCommand;
use App\Knowledge\Application\UseCase\Command\IndexDocument\IndexDocumentCommandHandler;
use App\Knowledge\Domain\Model\Document;
use App\Knowledge\Domain\Repository\DocumentRepositoryInterface;
use App\Knowledge\Domain\Service\DocumentStorage;
use App\Knowledge\Domain\Service\InjectionDetector;
use App\Knowledge\Domain\Service\PdfTextExtractor;
use App\Tests\Integration\DatabaseTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\NullLogger;
use Symfony\AI\Platform\Vector\Vector;
use Symfony\AI\Store\Document\TextDocument;
use Symfony\AI\Store\Document\VectorDocument;
use Symfony\AI\Store\Document\VectorizerInterface;

final class IndexDocumentTest extends DatabaseTestCase
{
    public function testFailedWriteKeepsTheOldChunks(): void
    {
        $document = $this->saveDocument('regulamin.pdf');
        $this->index($document, [1 => 'old'], [768]);

        try {
            // The chunks table accepts only vectors of size 768.
            $this->index($document, [1 => 'new 1', 2 => 'new 2'], [768, 3]);
            self::fail('The second chunk was saved.');
        } catch (\PDOException) {
        }

        self::assertSame(['old'], $this->chunkTexts($document));
        self::assertSame('processing', $this->connection->fetchOne('SELECT status FROM document'));
    }

    public function testFailedWriteKeepsTheOldChunksAfterReconnecting(): void
    {
        $document = $this->saveDocument('regulamin.pdf');
        $this->index($document, [1 => 'old'], [768]);

        // Doctrine opens a new connection with the next query, as in a worker that lost its connection.
        $this->connection->close();

        try {
            $this->index($document, [1 => 'new 1', 2 => 'new 2'], [768, 3]);
            self::fail('The second chunk was saved.');
        } catch (\PDOException) {
        }

        self::assertSame(['old'], $this->chunkTexts($document));
    }

    public function testReindexingReplacesOnlyTheChunksOfTheDocument(): void
    {
        $document = $this->saveDocument('regulamin.pdf');
        $other = $this->saveDocument('inny.pdf');
        $this->index($document, [1 => 'old'], [768]);
        $this->index($other, [1 => 'other'], [768]);

        $this->index($document, [1 => 'new 1', 2 => 'new 2'], [768, 768]);

        self::assertSame(['new 1', 'new 2'], $this->chunkTexts($document));
        self::assertSame(['other'], $this->chunkTexts($other));
        self::assertSame(['ready', 'ready'], $this->connection->fetchFirstColumn('SELECT status FROM document'));
    }

    /**
     * @param non-empty-array<int, string> $pages
     * @param list<int>                    $dimensions vector size for each page
     */
    private function index(Document $document, array $pages, array $dimensions): void
    {
        $extractor = $this->createStub(PdfTextExtractor::class);
        $extractor->method('extract')->willReturn($pages);

        $vectorizer = $this->createStub(VectorizerInterface::class);
        $vectorizer->method('vectorize')->willReturnCallback(static fn (array $documents): array => array_map(
            static fn (TextDocument $document, int $size): VectorDocument => new VectorDocument(
                $document->getId(),
                new Vector(array_fill(0, $size, 0.1)),
                $document->getMetadata(),
            ),
            $documents,
            $dimensions,
        ));

        $handler = new IndexDocumentCommandHandler(
            self::getContainer()->get(EntityManagerInterface::class),
            self::getContainer()->get(DocumentRepositoryInterface::class),
            $this->createStub(DocumentStorage::class),
            $extractor,
            new InjectionDetector(),
            $vectorizer,
            self::getContainer()->get(ChunkStore::class),
            new NullLogger(),
        );

        $handler(new IndexDocumentCommand($document->id));
    }

    /**
     * @return list<string>
     */
    private function chunkTexts(Document $document): array
    {
        return $this->connection->fetchFirstColumn(
            "SELECT metadata->>'_text' FROM chunks WHERE metadata->>'document_id' = :id ORDER BY metadata->>'page'",
            ['id' => $document->id->toRfc4122()],
        );
    }
}
