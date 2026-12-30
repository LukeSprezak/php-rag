<?php

declare(strict_types=1);

namespace App\Knowledge\Domain\Exception;

/**
 * Permanent problem with the file: a retry would give the same result.
 */
final class PdfExtractionFailedException extends \RuntimeException
{
}
