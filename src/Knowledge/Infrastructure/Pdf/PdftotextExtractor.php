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
            throw new PdfExtractionFailedException('Nie udało się odczytać PDF: '.trim($process->getErrorOutput()));
        }

        $pages = [];

        // JSONB w PostgreSQL nie przyjmuje znaku NUL, który trafia się w tekście z PDF.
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
