<?php

declare(strict_types=1);

namespace App\Knowledge\Infrastructure\ReadModel;

use App\Knowledge\Application\Dto\DocumentDto;
use App\Knowledge\Application\ReadModel\DocumentReader;
use Doctrine\DBAL\Connection;

final readonly class DbalDocumentReader implements DocumentReader
{
    public function __construct(private Connection $connection)
    {
    }

    #[\Override]
    public function findAll(): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, filename, status, failure_reason, uploaded_at FROM document ORDER BY id DESC',
        );

        return array_map(static fn (array $row): DocumentDto => new DocumentDto(
            $row['id'],
            $row['filename'],
            $row['status'],
            $row['failure_reason'],
            new \DateTimeImmutable($row['uploaded_at'], new \DateTimeZone('UTC'))->format(\DATE_ATOM),
        ), $rows);
    }
}
