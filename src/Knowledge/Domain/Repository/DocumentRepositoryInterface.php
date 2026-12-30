<?php

declare(strict_types=1);

namespace App\Knowledge\Domain\Repository;

use App\Knowledge\Domain\Model\Document;
use Symfony\Component\Uid\Uuid;

interface DocumentRepositoryInterface
{
    public function find(Uuid $id): ?Document;

    /**
     * Locks the row until the end of the current transaction.
     */
    public function findForUpdate(Uuid $id): ?Document;

    public function save(Document $document): void;

    public function remove(Document $document): void;
}
