<?php

declare(strict_types=1);

namespace App\Knowledge\Application\UseCase\Command\IndexDocument;

use Symfony\Component\Messenger\Attribute\AsMessage;
use Symfony\Component\Uid\Uuid;

#[AsMessage('async')]
final readonly class IndexDocumentCommand
{
    public function __construct(
        public Uuid $documentId
    ) {
    }
}
