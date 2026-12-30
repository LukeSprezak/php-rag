<?php

declare(strict_types=1);

namespace App\Knowledge\Infrastructure\Pdf;

use App\Knowledge\Domain\Exception\PdfExtractionFailedException;
use App\Knowledge\Domain\Service\PdfTextExtractor;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

final class PdftotextExtractor implements PdfTextExtractor
{
    #[\Override]
    public function extract(string $path): array
    {
        $process = new Process(['pdftotext', '-enc', 'UTF-8', $path, '-'], timeout: 60);

        try {
            $process->run();
        } catch (ProcessTimedOutException $exception) {
            throw new PdfExtractionFailedException('Odczyt PDF przekroczył limit czasu.', previous: $exception);
        }

        if (!$process->isSuccessful()) {
            throw new PdfExtractionFailedException('Nie udało się odczytać PDF.', previous: new \RuntimeException(trim($process->getErrorOutput())));
        }

        $pages = [];

        // PostgreSQL JSONB rejects the NUL character, which can occur in text extracted from a PDF.
        foreach (explode("\f", str_replace("\0", '', $process->getOutput())) as $index => $text) {
            if ('' !== $text = trim($text)) {
                $pages[$index + 1] = $text;
            }
        }

        if ([] === $pages) {
            throw new PdfExtractionFailedException('PDF nie zawiera tekstu (prawdopodobnie skan).');
        }

        return $pages;
    }
}
