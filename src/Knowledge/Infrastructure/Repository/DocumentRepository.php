<?php

declare(strict_types=1);

namespace App\Knowledge\Infrastructure\Repository;

use App\Knowledge\Domain\Model\Document;
use App\Knowledge\Domain\Repository\DocumentRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final readonly class DocumentRepository implements DocumentRepositoryInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    #[\Override]
    public function find(Uuid $id): ?Document
    {
        return $this->entityManager->find(Document::class, $id);
    }

    #[\Override]
    public function save(Document $document): void
    {
        $this->entityManager->persist($document);
        $this->entityManager->flush();
    }
}
