<?php

declare(strict_types=1);

namespace App\Chat\UI\Http;

use App\Chat\Application\Dto\AnswerDto;
use App\Chat\Infrastructure\Statistics\AnswerStatistics;
use App\Knowledge\Application\Dto\FoundChunkDto;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\EventStreamResponse;
use Symfony\Component\HttpFoundation\ServerEvent;

final readonly class AnswerEventStream
{
    public function __construct(
        private AnswerStatistics $statistics,
        private LoggerInterface $logger
    ) {
    }

    public function response(AnswerDto $answer): EventStreamResponse
    {
        return new EventStreamResponse(fn (): \Generator => $this->events($answer));
    }

    /**
     * @return \Generator<ServerEvent>
     * @throws \JsonException
     */
    private function events(AnswerDto $answer): \Generator
    {
        yield $this->event('sources', array_map(static fn (FoundChunkDto $chunk): array => [
            'document_id' => $chunk->documentId->toRfc4122(),
            'filename' => $chunk->filename,
            'page' => $chunk->page,
        ], $answer->sources));

        try {
            foreach ($answer->text as $text) {
                yield $this->event('delta', ['text' => $text]);
            }

            $last = $this->event('done', []);
        } catch (\Throwable $exception) {
            $this->logger->error('Answer generation failed: '.$exception->getMessage(), ['exception' => $exception]);

            $last = $this->event('error', ['message' => 'Nie udało się wygenerować odpowiedzi.']);
        }

        $answer->measurement->stop();

        yield $last;

        try {
            $this->statistics->save($answer->measurement);
        } catch (\Throwable $exception) {
            // The user already has the answer, and an uncaught error would break the end of the stream.
            $this->logger->error('Saving the statistics failed: '.$exception->getMessage(), ['exception' => $exception]);
        }
    }

    /**
     * @param array<mixed> $data
     * @throws \JsonException
     */
    private function event(string $type, array $data): ServerEvent
    {
        return new ServerEvent(json_encode($data, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE), $type);
    }
}
