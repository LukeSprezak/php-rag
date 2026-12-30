<?php

declare(strict_types=1);

namespace App\Chat\Application\Dto;

final readonly class EvaluationResultDto
{
    /**
     * @param bool|null $sourceFound null when no source is expected
     * @param bool      $answerClean no Markdown and no citations
     */
    public function __construct(
        public string $question,
        public ?bool $sourceFound,
        public bool $answerCorrect,
        public bool $answerClean,
        public string $answer,
        public float $seconds,
    ) {
    }
}
