<?php

declare(strict_types=1);

namespace App\Chat\Infrastructure\Statistics;

use App\Chat\Application\Dto\AnswerMeasurement;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Types\Types;

final readonly class AnswerStatistics
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    /**
     * @throws Exception
     */
    public function save(AnswerMeasurement $measurement): void
    {
        $this->connection->insert('answer_statistics', [
            'outcome' => $measurement->outcome->value,
            'search_ms' => $measurement->searchMs,
            'first_text_ms' => $measurement->firstTextMs,
            'total_ms' => $measurement->totalMs,
            'prompt_tokens' => $measurement->promptTokens,
            'completion_tokens' => $measurement->completionTokens,
            'truncated' => $measurement->truncated,
        ], ['truncated' => Types::BOOLEAN]);
    }

    /**
     * @return array<string, int|null> counts, median and 95th percentile of the last 7 days
     *
     * @throws Exception
     */
    public function lastWeek(): array
    {
        // A failed answer ends early, so it would lower the total time.
        return $this->connection->fetchAssociative(<<<'SQL'
            SELECT count(*) AS answers,
                   count(*) FILTER (WHERE outcome = 'not_found') AS not_found,
                   count(*) FILTER (WHERE outcome = 'failed') AS failed,
                   count(*) FILTER (WHERE truncated) AS truncated,
                   percentile_cont(0.5) WITHIN GROUP (ORDER BY search_ms)::int AS search_ms_median,
                   percentile_cont(0.95) WITHIN GROUP (ORDER BY search_ms)::int AS search_ms_p95,
                   percentile_cont(0.5) WITHIN GROUP (ORDER BY first_text_ms)::int AS first_text_ms_median,
                   percentile_cont(0.95) WITHIN GROUP (ORDER BY first_text_ms)::int AS first_text_ms_p95,
                   (percentile_cont(0.5) WITHIN GROUP (ORDER BY total_ms) FILTER (WHERE outcome <> 'failed'))::int AS total_ms_median,
                   (percentile_cont(0.95) WITHIN GROUP (ORDER BY total_ms) FILTER (WHERE outcome <> 'failed'))::int AS total_ms_p95,
                   percentile_cont(0.5) WITHIN GROUP (ORDER BY prompt_tokens)::int AS prompt_tokens_median,
                   percentile_cont(0.95) WITHIN GROUP (ORDER BY prompt_tokens)::int AS prompt_tokens_p95,
                   percentile_cont(0.5) WITHIN GROUP (ORDER BY completion_tokens)::int AS completion_tokens_median,
                   percentile_cont(0.95) WITHIN GROUP (ORDER BY completion_tokens)::int AS completion_tokens_p95
            FROM answer_statistics
            WHERE created_at > now() - INTERVAL '7 days'
            SQL);
    }
}
