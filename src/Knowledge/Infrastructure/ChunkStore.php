<?php

declare(strict_types=1);

namespace App\Knowledge\Infrastructure;

use Doctrine\DBAL\Connection;
use Symfony\AI\Platform\Vector\Vector;
use Symfony\AI\Store\Document\VectorDocumentInterface;
use Symfony\AI\Store\Query\TextQuery;
use Symfony\AI\Store\Query\VectorQuery;
use Symfony\AI\Store\StoreInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;

final readonly class ChunkStore
{
    public function __construct(
        private Connection $connection,
        #[Autowire(service: 'ai.store.postgres.chunks')]
        private StoreInterface $store,
    ) {
    }

    /**
     * @param list<VectorDocumentInterface> $chunks
     */
    public function replace(Uuid $documentId, array $chunks): void
    {
        // Store z Symfony AI usuwa tylko po id chunka.
        $this->connection->executeStatement(
            "DELETE FROM chunks WHERE metadata->>'document_id' = :documentId",
            ['documentId' => $documentId->toRfc4122()],
        );

        $this->store->add($chunks);
    }

    /**
     * @return list<VectorDocumentInterface>
     */
    public function findByVector(Vector $vector, int $limit): array
    {
        return iterator_to_array($this->store->query(new VectorQuery($vector), ['limit' => $limit]), false);
    }

    /**
     * @param non-empty-list<string> $terms łączone przez OR
     *
     * @return list<VectorDocumentInterface>
     */
    public function findByTerms(array $terms, int $limit): array
    {
        return iterator_to_array($this->store->query(new TextQuery($terms), ['limit' => $limit]), false);
    }
}
