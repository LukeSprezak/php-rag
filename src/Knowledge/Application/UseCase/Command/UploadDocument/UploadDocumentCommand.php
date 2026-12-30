<?php

declare(strict_types=1);

namespace App\Knowledge\Application\UseCase\Command\UploadDocument;

use Symfony\Component\Uid\Uuid;

final readonly class UploadDocumentCommand
{
    public function __construct(
        public Uuid $documentId,
        public string $sourcePath,
        public string $filename,
    ) {
    }
}
