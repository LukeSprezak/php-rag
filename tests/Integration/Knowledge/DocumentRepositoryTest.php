<?php

declare(strict_types=1);

namespace App\Tests\Integration\Knowledge;

use App\Knowledge\Domain\Repository\DocumentRepositoryInterface;
use App\Tests\Integration\DatabaseTestCase;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\DriverException;

final class DocumentRepositoryTest extends DatabaseTestCase
{
    private const string LOCK_NOT_AVAILABLE = '55P03';

    public function testFindForUpdateLocksTheRow(): void
    {
        $document = $this->saveDocument('regulamin.pdf');
        $otherConnection = DriverManager::getConnection($this->connection->getParams());

        $this->connection->beginTransaction();
        self::getContainer()->get(DocumentRepositoryInterface::class)->findForUpdate($document->id);

        try {
            $otherConnection->fetchOne('SELECT id FROM document FOR UPDATE NOWAIT');
            self::fail('The row is not locked.');
        } catch (DriverException $exception) {
            self::assertSame(self::LOCK_NOT_AVAILABLE, $exception->getSQLState());
        } finally {
            $this->connection->rollBack();
            $otherConnection->close();
        }
    }
}
