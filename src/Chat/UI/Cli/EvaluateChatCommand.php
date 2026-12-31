<?php

declare(strict_types=1);

namespace App\Chat\UI\Cli;

use App\Chat\Application\Dto\EvaluationCaseDto;
use App\Chat\Application\Dto\EvaluationResultDto;
use App\Chat\Application\Service\EvaluateChat;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;

#[AsCommand('app:chat:evaluate', 'Asks the questions from evaluation/questions.yaml and scores the answers. Upload evaluation/documents first.')]
final readonly class EvaluateChatCommand
{
    public function __construct(
        private EvaluateChat $evaluateChat,
        #[Autowire('%kernel.project_dir%/evaluation/questions.yaml')]
        private string $questionsPath,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $results = [];

        foreach (($this->evaluateChat)(array_map($this->case(...), Yaml::parseFile($this->questionsPath))) as $result) {
            $results[] = $result;
            $this->show($io, $result);
        }

        $withSource = array_filter($results, static fn (EvaluationResultDto $result): bool => null !== $result->sourceFound);

        $io->newLine();
        $io->writeln(\sprintf(
            'Sources %d/%d, answers %d/%d, clean %d/%d, average %.1f s',
            \count(array_filter($withSource, static fn (EvaluationResultDto $result): bool => $result->sourceFound)),
            \count($withSource),
            \count(array_filter($results, static fn (EvaluationResultDto $result): bool => $result->answerCorrect)),
            \count($results),
            \count(array_filter($results, static fn (EvaluationResultDto $result): bool => $result->answerClean)),
            \count($results),
            array_sum(array_column($results, 'seconds')) / \count($results),
        ));

        return Command::SUCCESS;
    }

    /**
     * @param array{question: string, source?: string, answer?: list<string>, forbidden?: list<string>, follow_up?: array<mixed>} $case
     */
    private function case(array $case): EvaluationCaseDto
    {
        return new EvaluationCaseDto(
            $case['question'],
            $case['source'] ?? null,
            $case['answer'] ?? [],
            $case['forbidden'] ?? [],
            isset($case['follow_up']) ? $this->case($case['follow_up']) : null,
        );
    }

    private function show(SymfonyStyle $io, EvaluationResultDto $result): void
    {
        $io->writeln(\sprintf(
            '%s  source: %s  clean: %s  %4.1f s  %s',
            $result->answerCorrect ? '<info>OK  </info>' : '<error>FAIL</error>',
            match ($result->sourceFound) {
                true => 'yes',
                false => 'NO ',
                null => '-  ',
            },
            $result->answerClean ? 'yes' : 'NO ',
            $result->seconds,
            OutputFormatter::escape($result->question),
        ));

        if (!$result->answerCorrect) {
            $io->writeln('      '.OutputFormatter::escape(str_replace("\n", "\n      ", $result->answer)));
        }
    }
}
