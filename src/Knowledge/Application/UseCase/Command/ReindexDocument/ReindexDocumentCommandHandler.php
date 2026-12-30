<?php

declare(strict_types=1);

namespace App\Knowledge\Application\UseCase\Command\ReindexDocument;

use App\Knowledge\Application\UseCase\Command\IndexDocument\IndexDocumentCommand;
use App\Knowledge\Domain\Exception\DocumentNotFoundException;
use App\Knowledge\Domain\Repository\DocumentRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
final readonly class ReindexDocumentCommandHandler
{
    public function __construct(
        private DocumentRepositoryInterface $documents,
        private MessageBusInterface $messageBus,
    ) {
    }

    /**
     * @throws DocumentNotFoundException|ExceptionInterface
     */
    public function __invoke(ReindexDocumentCommand $command): void
    {
        $document = $this->documents->find($command->documentId)
            ?? throw new DocumentNotFoundException(\sprintf('Document "%s" not found.', $command->documentId));

        $document->requeue();
        $this->documents->save($document);

        $this->messageBus->dispatch(new IndexDocumentCommand($command->documentId));
    }
}
