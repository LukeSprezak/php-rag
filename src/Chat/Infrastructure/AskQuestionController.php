<?php

declare(strict_types=1);

namespace App\Chat\Infrastructure;

use App\Chat\Application\Answer;
use App\Chat\Application\AskQuestion;
use App\Knowledge\Application\FoundChunk;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\EventStreamResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ServerEvent;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Uid\UuidV7;

final class AskQuestionController
{
    public function __construct(
        private AskQuestion $askQuestion,
        private LoggerInterface $logger,
    ) {
    }

    #[Route('/chats/{id}/messages', requirements: ['id' => Requirement::UUID_V7], methods: [Request::METHOD_POST])]
    public function __invoke(UuidV7 $id, Request $request): EventStreamResponse
    {
        $question = trim($request->getPayload()->getString('question'));

        if ('' === $question || mb_strlen($question) > 1000) {
            throw new UnprocessableEntityHttpException('Pytanie musi mieć od 1 do 1000 znaków.');
        }

        $answer = ($this->askQuestion)($id, $question);

        return new EventStreamResponse(fn (): \Generator => $this->events($answer));
    }

    /**
     * @return \Generator<ServerEvent>
     */
    private function events(Answer $answer): \Generator
    {
        yield $this->event('sources', array_map(static fn (FoundChunk $chunk): array => [
            'document_id' => $chunk->documentId->toRfc4122(),
            'filename' => $chunk->filename,
            'page' => $chunk->page,
        ], $answer->sources));

        try {
            foreach ($answer->text as $text) {
                yield $this->event('delta', ['text' => $text]);
            }
        } catch (\Throwable $exception) {
            $this->logger->error('Answer generation failed: '.$exception->getMessage(), ['exception' => $exception]);

            yield $this->event('error', ['message' => 'Nie udało się wygenerować odpowiedzi.']);

            return;
        }

        yield $this->event('done', []);
    }

    /**
     * @param array<mixed> $data
     */
    private function event(string $type, array $data): ServerEvent
    {
        return new ServerEvent(json_encode($data, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE), $type);
    }
}
