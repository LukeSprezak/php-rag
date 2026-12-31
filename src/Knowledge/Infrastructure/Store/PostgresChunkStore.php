<?php

declare(strict_types=1);

namespace App\Knowledge\Infrastructure\Store;

use App\Knowledge\Application\Service\ChunkStore;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Symfony\AI\Platform\Vector\Vector;
use Symfony\AI\Store\Bridge\Postgres\Metric;
use Symfony\AI\Store\Bridge\Postgres\StoreFactory;
use Symfony\AI\Store\Document\VectorDocumentInterface;
use Symfony\AI\Store\Query\TextQuery;
use Symfony\AI\Store\Query\VectorQuery;
use Symfony\AI\Store\StoreInterface;
use Symfony\Component\Uid\Uuid;

final readonly class PostgresChunkStore implements ChunkStore
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    #[\Override]
    public function replace(Uuid $documentId, array $chunks): void
    {
        $this->remove($documentId);
        $this->store()->add($chunks);
    }

    /**
     * @throws Exception
     */
    #[\Override]
    public function remove(Uuid $documentId): void
    {
        // The Symfony AI store can only remove chunks by chunk id.
        $this->connection->executeStatement(
            "DELETE FROM chunks WHERE metadata->>'document_id' = :documentId",
            ['documentId' => $documentId->toRfc4122()],
        );
    }

    #[\Override]
    public function findByVector(Vector $vector, int $limit): array
    {
        return iterator_to_array($this->store()->query(new VectorQuery($vector), ['limit' => $limit]), false);
    }

    #[\Override]
    public function findByTerms(array $terms, int $limit): array
    {
        return iterator_to_array($this->store()->query(new TextQuery($terms), ['limit' => $limit]), false);
    }

    /**
     * The store keeps the PDO connection it was created with, so a shared store would leave the transaction when Doctrine reconnects.
     */
    private function store(): StoreInterface
    {
        return StoreFactory::createStoreFromDbal($this->connection, 'chunks', metric: Metric::Cosine, lang: 'polish_simple');
    }
}
