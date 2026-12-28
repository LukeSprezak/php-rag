<?php

declare(strict_types=1);

namespace App\Knowledge\Application;

use Symfony\Component\Messenger\Attribute\AsMessage;
use Symfony\Component\Uid\Uuid;

#[AsMessage('async')]
final readonly class IndexDocument
{
    public function __construct(
        public Uuid $documentId
    ) {
    }
}
