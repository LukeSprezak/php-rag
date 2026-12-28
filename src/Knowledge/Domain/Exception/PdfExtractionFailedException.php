<?php

declare(strict_types=1);

namespace App\Knowledge\Domain\Exception;

/**
 * Trwały problem z plikiem: ponowienie dałoby ten sam wynik.
 */
final class PdfExtractionFailedException extends \RuntimeException
{
}
