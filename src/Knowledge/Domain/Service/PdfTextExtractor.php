<?php

declare(strict_types=1);

namespace App\Knowledge\Domain\Service;

use App\Knowledge\Domain\Exception\PdfExtractionFailedException;

interface PdfTextExtractor
{
    /**
     * @return non-empty-array<int, string>
     *
     * @throws PdfExtractionFailedException
     */
    public function extract(string $path): array;
}
