<?php

declare(strict_types=1);

namespace App\Knowledge\Domain\Model;

use App\Knowledge\Domain\Enum\DocumentStatus;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
class Document
{
    #[ORM\Column(enumType: DocumentStatus::class)]
    public private(set) DocumentStatus $status = DocumentStatus::Uploaded;

    #[ORM\Column(type: 'text', nullable: true)]
    public private(set) ?string $failureReason = null;

    public function __construct(
        #[ORM\Id, ORM\Column(type: 'uuid')]
        private(set) Uuid $id,
        #[ORM\Column]
        private(set) string $filename,
        #[ORM\Column]
        private(set) \DateTimeImmutable $uploadedAt,
    ) {
    }

    public function requeue(): void
    {
        $this->status = DocumentStatus::Uploaded;
        $this->failureReason = null;
    }

    public function startProcessing(): void
    {
        $this->status = DocumentStatus::Processing;
        $this->failureReason = null;
    }

    public function markReady(): void
    {
        $this->status = DocumentStatus::Ready;
    }

    public function markFailed(string $reason): void
    {
        $this->status = DocumentStatus::Failed;
        $this->failureReason = $reason;
    }
}
