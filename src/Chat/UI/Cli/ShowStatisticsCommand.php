<?php

declare(strict_types=1);

namespace App\Chat\UI\Cli;

use App\Chat\Infrastructure\Statistics\AnswerStatistics;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:chat:stats', 'Shows the response times and tokens of the last 7 days.')]
final readonly class ShowStatisticsCommand
{
    public function __construct(
        private AnswerStatistics $statistics,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $week = $this->statistics->lastWeek();

        $io->writeln(\sprintf(
            'Answers %d, not found %d, failed %d, truncated %d',
            $week['answers'],
            $week['not_found'],
            $week['failed'],
            $week['truncated'],
        ));
        $io->table(['', 'Median', '95th percentile'], [
            ['Search (ms)', $week['search_ms_median'], $week['search_ms_p95']],
            ['First text (ms)', $week['first_text_ms_median'], $week['first_text_ms_p95']],
            ['Total (ms)', $week['total_ms_median'], $week['total_ms_p95']],
            ['Prompt tokens', $week['prompt_tokens_median'], $week['prompt_tokens_p95']],
            ['Answer tokens', $week['completion_tokens_median'], $week['completion_tokens_p95']],
        ]);

        return Command::SUCCESS;
    }
}
