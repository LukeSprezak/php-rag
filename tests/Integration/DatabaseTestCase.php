<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Knowledge\Domain\Model\Document;
use App\Knowledge\Domain\Repository\DocumentRepositoryInterface;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

abstract class DatabaseTestCase extends KernelTestCase
{
    protected Connection $connection;

    #[\Override]
    protected function setUp(): void
    {
        $this->connection = self::getContainer()->get(Connection::class);
        $this->connection->executeStatement('TRUNCATE document, chunks');
    }

    protected function saveDocument(string $filename): Document
    {
        $document = new Document(Uuid::v7(), $filename, new \DateTimeImmutable('2026-12-31 10:00:00'));
        self::getContainer()->get(DocumentRepositoryInterface::class)->save($document);

        return $document;
    }
}
