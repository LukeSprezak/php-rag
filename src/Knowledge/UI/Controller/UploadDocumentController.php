<?php

declare(strict_types=1);

namespace App\Knowledge\UI\Controller;

use App\Knowledge\Application\UseCase\Command\UploadDocument\UploadDocumentCommand;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapUploadedFile;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints\File;

#[AsController]
final readonly class UploadDocumentController
{
    public function __construct(
        private MessageBusInterface $messageBus,
    ) {
    }

    #[IsGranted('ROLE_EDITOR')]
    #[Route('/documents', methods: [Request::METHOD_POST])]
    public function __invoke(
        #[MapUploadedFile(new File(
            mimeTypes: ['application/pdf'],
            filenameMaxLength: 255,
            filenameCountUnit: File::FILENAME_COUNT_CODEPOINTS,
        ))]
        UploadedFile $file,
    ): JsonResponse {
        $id = Uuid::v7();

        $this->messageBus->dispatch(new UploadDocumentCommand($id, $file->getPathname(), $file->getClientOriginalName()));

        return new JsonResponse(['id' => $id], Response::HTTP_ACCEPTED);
    }
}
