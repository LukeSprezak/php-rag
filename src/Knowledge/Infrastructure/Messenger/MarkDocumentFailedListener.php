<?php

declare(strict_types=1);

namespace App\Knowledge\Infrastructure\Messenger;

use App\Knowledge\Application\IndexDocument;
use App\Knowledge\Domain\Document;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\Exception\HandlerFailedException;

#[AsEventListener]
final readonly class MarkDocumentFailedListener
{
    public function __construct(private ManagerRegistry $doctrine)
    {
    }

    public function __invoke(WorkerMessageFailedEvent $event): void
    {
        $message = $event->getEnvelope()->getMessage();

        if (!$message instanceof IndexDocument || $event->willRetry()) {
            return;
        }

        $error = $event->getThrowable();

        if ($error instanceof HandlerFailedException) {
            $error = $error->getPrevious();
        }

        $entityManager = $this->doctrine->resetManager();
        $entityManager->find(Document::class, $message->documentId)->markFailed($error->getMessage());
        $entityManager->flush();
    }
}
