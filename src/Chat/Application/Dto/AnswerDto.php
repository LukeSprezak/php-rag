<?php

declare(strict_types=1);

namespace App\Chat\Application\Dto;

use App\Knowledge\Application\Dto\FoundChunkDto;

final readonly class AnswerDto
{
    /**
     * @param list<FoundChunkDto> $sources
     * @param iterable<string> $text
     */
    public function __construct(
        public array $sources,
        public iterable $text,
        public AnswerMeasurement $measurement,
    ) {
    }
}
