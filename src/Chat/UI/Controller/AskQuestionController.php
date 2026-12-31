<?php

declare(strict_types=1);

namespace App\Chat\UI\Controller;

use App\Chat\Application\Dto\AnswerDto;
use App\Chat\Application\Dto\AnswerMeasurement;
use App\Chat\Application\Service\AskQuestion;
use App\Chat\Infrastructure\Http\Request\AskQuestionRequest;
use App\Chat\UI\Http\AnswerEventStream;
use App\Chat\UI\Http\ConversationKey;
use App\Identity\Domain\Model\User;
use Symfony\Component\HttpFoundation\EventStreamResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Attribute\RateLimit;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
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
    #[RateLimit('questions', key: static function (array $args): string { return $args['user']->id->toRfc4122(); })]
    public function __invoke(UuidV7 $id, #[MapRequestPayload] AskQuestionRequest $request, #[CurrentUser] User $user): EventStreamResponse
    {
        return $this->eventStream->response(fn (AnswerMeasurement $measurement): AnswerDto => ($this->askQuestion)(
            ConversationKey::forUser($id, $user->id),
            $request->question,
            $measurement,
        ));
    }
}
