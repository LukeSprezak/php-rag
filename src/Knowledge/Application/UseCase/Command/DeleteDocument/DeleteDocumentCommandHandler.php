<?php

declare(strict_types=1);

namespace App\Knowledge\Application\UseCase\Command\DeleteDocument;

use App\Knowledge\Application\Service\ChunkStore;
use App\Knowledge\Domain\Exception\DocumentNotFoundException;
use App\Knowledge\Domain\Repository\DocumentRepositoryInterface;
use App\Knowledge\Domain\Service\DocumentStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class DeleteDocumentCommandHandler
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private DocumentRepositoryInterface $documents,
        private ChunkStore $chunks,
        private DocumentStorage $storage,
    ) {
    }

    /**
     * @throws DocumentNotFoundException
     */
    public function __invoke(DeleteDocumentCommand $command): void
    {
        $this->entityManager->wrapInTransaction(function () use ($command): void {
            $document = $this->documents->findForUpdate($command->documentId)
                ?? throw new DocumentNotFoundException(\sprintf('Document "%s" not found.', $command->documentId));

            $this->chunks->remove($command->documentId);
            $this->documents->remove($document);
        });

        // After the commit: a failure here leaves an orphaned file, not a document without its file.
        $this->storage->remove($command->documentId);
    }
}
