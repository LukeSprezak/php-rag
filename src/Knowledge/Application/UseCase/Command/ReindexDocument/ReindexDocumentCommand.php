<?php

declare(strict_types=1);

namespace App\Knowledge\Application\UseCase\Command\ReindexDocument;

use Symfony\Component\Uid\Uuid;

final readonly class ReindexDocumentCommand
{
    public function __construct(
        public Uuid $documentId,
    ) {
    }
}
