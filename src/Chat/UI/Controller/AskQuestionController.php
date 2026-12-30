<?php

declare(strict_types=1);

namespace App\Chat\UI\Controller;

use App\Chat\Application\Service\AskQuestion;
use App\Chat\Infrastructure\Http\Request\AskQuestionRequest;
use App\Chat\UI\Http\AnswerEventStream;
use Symfony\Component\HttpFoundation\EventStreamResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Uid\UuidV7;

#[AsController]
final readonly class AskQuestionController
{
    public function __construct(
        private AskQuestion $askQuestion,
        private AnswerEventStream $eventStream,
    ) {
    }

    #[Route('/chats/{id}/messages', requirements: ['id' => Requirement::UUID_V7], methods: [Request::METHOD_POST])]
    public function __invoke(UuidV7 $id, #[MapRequestPayload] AskQuestionRequest $request): EventStreamResponse
    {
        return $this->eventStream->response(($this->askQuestion)($id, $request->question));
    }
}
