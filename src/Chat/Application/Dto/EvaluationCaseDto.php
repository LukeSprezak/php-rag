<?php

declare(strict_types=1);

namespace App\Chat\Application\Dto;

final readonly class EvaluationCaseDto
{
    /**
     * @param list<string> $answers
     */
    public function __construct(
        public string $question,
        public ?string $source,
        public array $answers,
        public ?self $followUp,
    ) {
    }
}
