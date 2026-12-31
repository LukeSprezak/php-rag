<?php

declare(strict_types=1);

namespace App\Chat\UI\Http;

use App\Chat\Application\Dto\AnswerDto;
use App\Chat\Application\Dto\AnswerMeasurement;
use App\Chat\Infrastructure\Statistics\AnswerStatistics;
use App\Knowledge\Application\Dto\FoundChunkDto;
use Psr\Log\LoggerInterface;
use Symfony\AI\Platform\Exception\ExceptionInterface;
use Symfony\Component\HttpFoundation\EventStreamResponse;
use Symfony\Component\HttpFoundation\ServerEvent;

final readonly class AnswerEventStream
{
    public function __construct(
        private AnswerStatistics $statistics,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @param \Closure(AnswerMeasurement): AnswerDto $ask called inside the stream, so a failed search is also reported and measured
     */
    public function response(\Closure $ask): EventStreamResponse
    {
        return new EventStreamResponse(fn (): \Generator => $this->events($ask));
    }

    /**
     * @param \Closure(AnswerMeasurement): AnswerDto $ask
     *
     * @return \Generator<ServerEvent>
     * @throws \JsonException
     */
    private function events(\Closure $ask): \Generator
    {
        $measurement = new AnswerMeasurement();

        try {
            $answer = $ask($measurement);

            yield $this->event('sources', array_map(static fn (FoundChunkDto $chunk): array => [
                'document_id' => $chunk->documentId->toRfc4122(),
                'filename' => $chunk->filename,
                'page' => $chunk->page,
            ], $answer->sources));

            foreach ($answer->text as $text) {
                yield $this->event('delta', ['text' => $text]);
            }

            $last = $this->event('done', []);
        } catch (\Throwable $exception) {
            $this->logger->error('Answer generation failed: '.$exception->getMessage(), ['exception' => $exception]);

            $last = $this->event('error', ['message' => $this->errorMessage($exception)]);
        }

        $measurement->stop();

        yield $last;

        try {
            $this->statistics->save($measurement);
        } catch (\Throwable $exception) {
            // The user already has the answer, and an uncaught error would break the end of the stream.
            $this->logger->error('Saving the statistics failed: '.$exception->getMessage(), ['exception' => $exception]);
        }
    }

    private function errorMessage(\Throwable $exception): string
    {
        return $exception instanceof ExceptionInterface
            ? 'Model jest teraz niedostępny. Spróbuj za chwilę.'
            : 'Nie udało się wygenerować odpowiedzi.';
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
