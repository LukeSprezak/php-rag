<?php

declare(strict_types=1);

namespace App\Knowledge\Application\Dto;

final readonly class DocumentDto
{
    public function __construct(
        public string $id,
        public string $filename,
        public string $status,
        public ?string $failureReason,
        public string $uploadedAt,
    ) {
    }
}
