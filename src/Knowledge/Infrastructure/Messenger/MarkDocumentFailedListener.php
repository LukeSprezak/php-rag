<?php

declare(strict_types=1);

namespace App\Knowledge\Infrastructure\Messenger;

use App\Knowledge\Application\UseCase\Command\IndexDocument\IndexDocumentCommand;
use App\Knowledge\Domain\Repository\DocumentRepositoryInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;

#[AsEventListener]
final readonly class MarkDocumentFailedListener
{
    public function __construct(
        private ManagerRegistry $doctrine,
        private DocumentRepositoryInterface $documents,
    ) {
    }

    public function __invoke(WorkerMessageFailedEvent $event): void
    {
        $message = $event->getEnvelope()->getMessage();

        if (!$message instanceof IndexDocumentCommand || $event->willRetry()) {
            return;
        }

        $this->doctrine->resetManager();

        $document = $this->documents->find($message->documentId);

        if (null === $document) {
            return;
        }

        $document->markFailed('Błąd przetwarzania, spróbuj ponownie później.');
        $this->documents->save($document);
    }
}
