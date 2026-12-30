<?php

declare(strict_types=1);

namespace App\Knowledge\Infrastructure\Repository;

use App\Knowledge\Domain\Model\Document;
use App\Knowledge\Domain\Repository\DocumentRepositoryInterface;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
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
    public function findForUpdate(Uuid $id): ?Document
    {
        // EntityManager::find() returns an already loaded entity even when its row no longer exists.
        return $this->entityManager
            ->createQuery('SELECT d FROM '.Document::class.' d WHERE d.id = :id')
            ->setParameter('id', $id, 'uuid')
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->setHint(Query::HINT_REFRESH, true)
            ->getOneOrNullResult();
    }

    #[\Override]
    public function save(Document $document): void
    {
        $this->entityManager->persist($document);
        $this->entityManager->flush();
    }

    #[\Override]
    public function remove(Document $document): void
    {
        $this->entityManager->remove($document);
        $this->entityManager->flush();
    }
}
