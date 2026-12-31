<?php

declare(strict_types=1);

namespace App\Tests\Integration\Chat;

use App\Chat\Infrastructure\Statistics\AnswerStatistics;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class AnswerStatisticsTest extends KernelTestCase
{
    private Connection $connection;

    #[\Override]
    protected function setUp(): void
    {
        $this->connection = self::getContainer()->get(Connection::class);
        $this->connection->executeStatement('TRUNCATE answer_statistics');
    }

    public function testMedianAndPercentileAreCalculated(): void
    {
        foreach (range(1, 21) as $number) {
            $this->insert($number * 100, 'answered');
        }
        $this->insert(1, 'failed');

        $week = new AnswerStatistics($this->connection)->lastWeek();

        self::assertSame(22, $week['answers']);
        self::assertSame(1, $week['failed']);
        self::assertSame(1100, $week['total_ms_median']);
        self::assertSame(2000, $week['total_ms_p95']);
        self::assertNull($week['prompt_tokens_median']);
    }

    public function testAnswersOlderThanAWeekAreSkipped(): void
    {
        $this->insert(100, 'answered', '6 days');
        $this->insert(900, 'answered', '8 days');

        $week = new AnswerStatistics($this->connection)->lastWeek();

        self::assertSame(1, $week['answers']);
        self::assertSame(100, $week['total_ms_median']);
    }

    private function insert(int $totalMs, string $outcome, string $age = '0 days'): void
    {
        $this->connection->executeStatement(
            'INSERT INTO answer_statistics (created_at, outcome, search_ms, total_ms, truncated) VALUES (now() - :age::interval, :outcome, 10, :total, false)',
            ['age' => $age, 'outcome' => $outcome, 'total' => $totalMs],
        );
    }
}
