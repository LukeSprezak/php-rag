<?php

declare(strict_types=1);

namespace App\Knowledge\Infrastructure;

use App\Knowledge\Application\UploadDocument;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class UploadDocumentController
{
    public function __construct(
        private UploadDocument $uploadDocument
    ) {
    }

    #[Route('/documents', methods: [Request::POST_METHOD])]
    public function __invoke(Request $request): JsonResponse
    {
        $file = $request->files->get('file');

        if (!$file instanceof UploadedFile || !$file->isValid()) {
            throw new BadRequestHttpException('Brak pliku w polu "file" lub przesyłanie zostało przerwane.');
        }

        $filename = $file->getClientOriginalName();

        if (mb_strlen($filename) > 255) {
            throw new UnprocessableEntityHttpException('Nazwa pliku może mieć najwyżej 255 znaków.');
        }

        if ('application/pdf' !== (new \finfo(\FILEINFO_MIME_TYPE))->file($file->getPathname())) {
            throw new UnprocessableEntityHttpException('Plik nie jest dokumentem PDF.');
        }

        $id = ($this->uploadDocument)($file->getPathname(), $filename);

        return new JsonResponse(['id' => $id], Response::HTTP_ACCEPTED);
    }
}
