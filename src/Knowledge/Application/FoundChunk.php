<?php

declare(strict_types=1);

namespace App\Knowledge\Application;

use Symfony\Component\Uid\Uuid;

final readonly class FoundChunk
{
    public function __construct(
        public Uuid $documentId,
        public string $filename,
        public int $page,
        public string $text,
    ) {
    }
}
