<?php

declare(strict_types=1);

namespace App\Knowledge\Application\UseCase\Command\DeleteDocument;

use Symfony\Component\Uid\Uuid;

final readonly class DeleteDocumentCommand
{
    public function __construct(
        public Uuid $documentId,
    ) {
    }
}
