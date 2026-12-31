<?php

declare(strict_types=1);

namespace App\Chat\Application\Dto;

use App\Chat\Application\Enum\AnswerOutcome;
use Symfony\AI\Platform\FinishReason\FinishReasonCase;
use Symfony\AI\Platform\Metadata\Metadata;

/**
 * Mutable, because the tokens are known only after the last word, when AnswerDto is already returned.
 * A time is null if the answer failed earlier.
 */
final class AnswerMeasurement
{
    private(set) ?int $searchMs = null;
    private(set) ?int $firstTextMs = null;
    private(set) int $totalMs;
    private(set) ?int $promptTokens = null;
    private(set) ?int $completionTokens = null;
    private(set) bool $truncated = false;

    /** Failed until the whole answer is generated. */
    private(set) AnswerOutcome $outcome = AnswerOutcome::Failed;

    private readonly int $startedAt;

    public function __construct()
    {
        $this->startedAt = hrtime(true);
    }

    public function searchFinished(): void
    {
        $this->searchMs = $this->elapsedMs();
    }

    public function textReceived(): void
    {
        $this->firstTextMs ??= $this->elapsedMs();
    }

    public function modelFinished(Metadata $metadata): void
    {
        $this->promptTokens = $metadata->get('token_usage')?->getPromptTokens();
        $this->completionTokens = $metadata->get('token_usage')?->getCompletionTokens();
        $this->truncated = $metadata->get('finish_reason')?->is(FinishReasonCase::LENGTH) ?? false;
    }

    public function answered(AnswerOutcome $outcome): void
    {
        $this->outcome = $outcome;
    }

    public function stop(): void
    {
        $this->totalMs = $this->elapsedMs();
    }

    private function elapsedMs(): int
    {
        return intdiv(hrtime(true) - $this->startedAt, 1_000_000);
    }
}
