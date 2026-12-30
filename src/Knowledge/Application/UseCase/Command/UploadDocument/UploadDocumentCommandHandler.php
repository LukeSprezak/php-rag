<?php

declare(strict_types=1);

namespace App\Knowledge\Application\UseCase\Command\UploadDocument;

use App\Knowledge\Application\UseCase\Command\IndexDocument\IndexDocumentCommand;
use App\Knowledge\Domain\Model\Document;
use App\Knowledge\Domain\Repository\DocumentRepositoryInterface;
use App\Knowledge\Domain\Service\DocumentStorage;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
final readonly class UploadDocumentCommandHandler
{
    public function __construct(
        private DocumentStorage $storage,
        private DocumentRepositoryInterface $documents,
        private MessageBusInterface $messageBus,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(UploadDocumentCommand $command): void
    {
        $this->storage->store($command->documentId, $command->sourcePath);
        $this->documents->save(new Document($command->documentId, $command->filename, $this->clock->now()));
        $this->messageBus->dispatch(new IndexDocumentCommand($command->documentId));
    }
}
