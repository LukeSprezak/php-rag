<?php

declare(strict_types=1);

namespace App\Knowledge\UI\Controller;

use App\Knowledge\Application\UseCase\Command\ReindexDocument\ReindexDocumentCommand;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\UuidV7;

#[AsController]
final readonly class ReindexDocumentController
{
    public function __construct(
        private MessageBusInterface $messageBus,
    ) {
    }

    #[IsGranted('ROLE_EDITOR')]
    #[Route('/documents/{id}/reindex', requirements: ['id' => Requirement::UUID_V7], methods: [Request::METHOD_POST])]
    public function __invoke(UuidV7 $id): Response
    {
        $this->messageBus->dispatch(new ReindexDocumentCommand($id));

        return new Response(status: Response::HTTP_ACCEPTED);
    }
}
