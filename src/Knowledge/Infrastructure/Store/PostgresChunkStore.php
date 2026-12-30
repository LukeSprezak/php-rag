<?php

declare(strict_types=1);

namespace App\Knowledge\Infrastructure\Store;

use App\Knowledge\Application\Service\ChunkStore;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Symfony\AI\Platform\Vector\Vector;
use Symfony\AI\Store\Document\VectorDocumentInterface;
use Symfony\AI\Store\Query\TextQuery;
use Symfony\AI\Store\Query\VectorQuery;
use Symfony\AI\Store\StoreInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;

final readonly class PostgresChunkStore implements ChunkStore
{
    public function __construct(
        private Connection $connection,
        #[Autowire(service: 'ai.store.postgres.chunks')]
        private StoreInterface $store,
    ) {
    }

    #[\Override]
    public function replace(Uuid $documentId, array $chunks): void
    {
        $this->remove($documentId);
        $this->store->add($chunks);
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
        return iterator_to_array($this->store->query(new VectorQuery($vector), ['limit' => $limit]), false);
    }

    #[\Override]
    public function findByTerms(array $terms, int $limit): array
    {
        return iterator_to_array($this->store->query(new TextQuery($terms), ['limit' => $limit]), false);
    }
}
