<?php

declare(strict_types=1);

namespace App\Knowledge\UI\Controller;

use App\Knowledge\Application\ReadModel\DocumentReader;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class ListDocumentsController
{
    public function __construct(
        private DocumentReader $documentReader,
    ) {
    }

    #[Route('/documents', methods: [Request::METHOD_GET])]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse($this->documentReader->findAll());
    }
}
