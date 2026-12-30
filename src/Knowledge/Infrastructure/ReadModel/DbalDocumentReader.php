<?php

declare(strict_types=1);

namespace App\Knowledge\Infrastructure\ReadModel;

use App\Knowledge\Application\Dto\DocumentDto;
use App\Knowledge\Application\ReadModel\DocumentReader;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;

final readonly class DbalDocumentReader implements DocumentReader
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    /**
     * @throws Exception
     */
    #[\Override]
    public function findAll(): array
    {
        $rows = $this->connection->fetchAllAssociative(<<<'SQL'
            SELECT id, filename, status,
                   failure_reason AS "failureReason",
                   to_char(uploaded_at, 'YYYY-MM-DD"T"HH24:MI:SS"+00:00"') AS "uploadedAt"
            FROM document
            ORDER BY id DESC
            SQL);

        return array_map(static fn (array $row): DocumentDto => new DocumentDto(...$row), $rows);
    }
}
