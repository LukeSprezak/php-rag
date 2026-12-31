<?php

declare(strict_types=1);

namespace App\Chat\Application\Service;

use App\Chat\Application\Dto\AnswerMeasurement;
use App\Chat\Application\Dto\EvaluationCaseDto;
use App\Chat\Application\Dto\EvaluationResultDto;
use App\Knowledge\Application\Dto\FoundChunkDto;
use Symfony\AI\Agent\MessageStore\MessageStoreInterface;
use Symfony\Component\Uid\UuidV7;

final readonly class EvaluateChat
{
    private const string MARKDOWN_OR_CITATION = '/[*`§\[]|^#|\.pdf|\bs\. ?\d|Informacja ta pochodzi/mu';

    public function __construct(
        private AskQuestion $askQuestion,
        private MessageStoreInterface $conversations,
    ) {
    }

    /**
     * @param list<EvaluationCaseDto> $cases
     *
     * @return iterable<EvaluationResultDto>
     */
    public function __invoke(array $cases): iterable
    {
        foreach ($cases as $case) {
            $chatId = new UuidV7();

            for ($turn = $case; null !== $turn; $turn = $turn->followUp) {
                yield $this->evaluate($chatId, $turn);
            }

            $this->conversations->delete($chatId);
        }
    }

    private function evaluate(UuidV7 $chatId, EvaluationCaseDto $case): EvaluationResultDto
    {
        $start = microtime(true);
        $answer = ($this->askQuestion)($chatId, $case->question, new AnswerMeasurement());
        $text = trim(implode('', iterator_to_array($answer->text, false)));

        return new EvaluationResultDto(
            $case->question,
            null === $case->source ? null : array_any(
                $answer->sources,
                static fn (FoundChunkDto $chunk): bool => $chunk->filename.':'.$chunk->page === $case->source,
            ),
            [] === $case->answers
                ? AskQuestion::NOT_FOUND === $text
                : $this->containsAny($text, $case->answers) && !$this->containsAny($text, $case->forbidden),
            1 !== preg_match(self::MARKDOWN_OR_CITATION, $text),
            $text,
            microtime(true) - $start,
        );
    }

    /**
     * @param list<string> $phrases
     */
    private function containsAny(string $text, array $phrases): bool
    {
        return array_any(
            $phrases,
            static fn (string $phrase): bool => str_contains(mb_strtolower($text), mb_strtolower($phrase)),
        );
    }
}
