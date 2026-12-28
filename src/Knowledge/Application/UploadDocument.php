<?php

declare(strict_types=1);

namespace App\Knowledge\Application;

use App\Knowledge\Domain\Document;
use App\Knowledge\Infrastructure\PdfStorage;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Uid\Uuid;

final class UploadDocument
{
    public function __construct(
        private PdfStorage $storage,
        private EntityManagerInterface $entityManager,
        private MessageBusInterface $bus,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(string $sourcePath, string $filename): Uuid
    {
        $id = Uuid::v7();

        $this->storage->store($id, $sourcePath);

        $this->entityManager->persist(new Document($id, $filename, $this->clock->now()));
        $this->entityManager->flush();

        $this->bus->dispatch(new IndexDocument($id));

        return $id;
    }
}
