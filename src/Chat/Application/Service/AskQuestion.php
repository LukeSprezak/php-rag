<?php

declare(strict_types=1);

namespace App\Chat\Application\Service;

use App\Chat\Application\Dto\AnswerDto;
use App\Chat\Application\Dto\AnswerMeasurement;
use App\Chat\Application\Enum\AnswerOutcome;
use App\Knowledge\Application\Dto\FoundChunkDto;
use App\Knowledge\Application\Service\SearchChunks;
use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Agent\Exception\ExceptionInterface;
use Symfony\AI\Agent\MessageStore\MessageStoreInterface;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Message\UserMessage;
use Symfony\AI\Platform\Result\Stream\Delta\TextDelta;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\UuidV7;

final readonly class AskQuestion
{
    private const int HISTORY_MESSAGES = 4;
    public const string NOT_FOUND = 'Nie ma tego w dokumentach.';

    // Not in ai.yaml: the bundle appends options to the model name, and the Ollama catalog (1.0.0-BETA1) rejects such a name.
    private const array MODEL_OPTIONS = ['num_ctx' => 4096, 'num_predict' => 500, 'temperature' => 0];

    public function __construct(
        private SearchChunks $searchChunks,
        #[Autowire(service: 'ai.agent.chat')]
        private AgentInterface $agent,
        #[Autowire(service: 'ai.message_store.cache.conversations')]
        private MessageStoreInterface $conversations,
    ) {
    }

    public function __invoke(UuidV7 $chatId, string $question, AnswerMeasurement $measurement): AnswerDto
    {
        $history = $this->conversations->load($chatId);
        $chunks = ($this->searchChunks)($this->searchText($history, $question));
        $measurement->searchFinished();

        return new AnswerDto($chunks, $this->answer($history, $chunks, $question, $measurement));
    }

    /**
     * The previous question gives context to follow-up questions such as "and when must it be returned?".
     */
    private function searchText(MessageBag $history, string $question): string
    {
        $previous = $history->getMessages()
                |> array_reverse(...)
                |> (static fn($x) => array_find($x, static fn($message): bool => $message instanceof UserMessage));

        return trim($previous?->asText().' '.$question);
    }

    /**
     * @param MessageBag $history
     * @param list<FoundChunkDto> $chunks
     * @param string $question
     * @param AnswerMeasurement $measurement
     * @return \Generator<string>
     * @throws ExceptionInterface
     * @throws \Symfony\AI\Platform\Exception\ExceptionInterface
     */
    private function answer(MessageBag $history, array $chunks, string $question, AnswerMeasurement $measurement): \Generator
    {
        $answer = '';

        if ([] === $chunks) {
            yield $answer = self::NOT_FOUND;
        } else {
            $execution = $this->agent->call($this->prompt($history, $chunks, $question), ['stream' => true] + self::MODEL_OPTIONS);

            foreach ($this->plainText($execution->asTextStream()) as $text) {
                $measurement->textReceived();
                $answer .= $text;

                yield $text;
            }

            $measurement->modelFinished($execution->getMetadata());
        }

        // Saved without the chunks to keep the history short, and only after the full answer.
        $this->conversations
            ->save($history->with(Message::ofUser($question))->with(Message::ofAssistant($answer)));
        $measurement->answered(self::NOT_FOUND === trim($answer) ? AnswerOutcome::NotFound : AnswerOutcome::Answered);
    }

    /**
     * The model adds bold and code marks despite the prompt, and a mark can be split between two deltas.
     *
     * @param iterable<TextDelta> $deltas
     *
     * @return \Generator<string>
     */
    private function plainText(iterable $deltas): \Generator
    {
        $held = '';

        foreach ($deltas as $delta) {
            $text = str_replace(['**', '`'], '', $held.$delta->getText());
            $held = str_ends_with($text, '*') ? '*' : '';
            $text = substr($text, 0, \strlen($text) - \strlen($held));

            if ('' !== $text) {
                yield $text;
            }
        }

        if ('' !== $held) {
            yield $held;
        }
    }

    /**
     * @param non-empty-list<FoundChunkDto> $chunks
     */
    private function prompt(MessageBag $history, array $chunks, string $question): MessageBag
    {
        $fragments = implode("\n\n", array_map(
            static fn (FoundChunkDto $chunk): string => \sprintf("[%s]\n%s", pathinfo($chunk->filename, \PATHINFO_FILENAME), $chunk->text),
            $this->groupByDocument($chunks),
        ));

        return new MessageBag(
            ...\array_slice($history->getMessages(), -self::HISTORY_MESSAGES),
            ...[Message::ofUser("Fragmenty dokumentów:\n\n$fragments\n\nPytanie: $question")],
        );
    }

    /**
     * Fragments of one document stand together, because the model mixes up values from similar documents.
     * Documents keep the order of their best fragment.
     *
     * @param non-empty-list<FoundChunkDto> $chunks
     *
     * @return non-empty-list<FoundChunkDto>
     */
    private function groupByDocument(array $chunks): array
    {
        $documents = [];

        foreach ($chunks as $chunk) {
            $documents[(string) $chunk->documentId][] = $chunk;
        }

        return array_merge(...array_values($documents));
    }
}
