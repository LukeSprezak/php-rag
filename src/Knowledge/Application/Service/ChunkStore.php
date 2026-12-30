<?php

declare(strict_types=1);

namespace App\Knowledge\Application\Service;

use Symfony\AI\Platform\Vector\Vector;
use Symfony\AI\Store\Document\VectorDocumentInterface;
use Symfony\Component\Uid\Uuid;

interface ChunkStore
{
    /**
     * @param list<VectorDocumentInterface> $chunks
     */
    public function replace(Uuid $documentId, array $chunks): void;

    public function remove(Uuid $documentId): void;

    /**
     * @return list<VectorDocumentInterface>
     */
    public function findByVector(Vector $vector, int $limit): array;

    /**
     * @param non-empty-list<string> $terms combined with OR
     *
     * @return list<VectorDocumentInterface>
     */
    public function findByTerms(array $terms, int $limit): array;
}
