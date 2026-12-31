<?php

declare(strict_types=1);

namespace App\Identity\UI\Controller;

use App\Identity\Domain\Model\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[AsController]
final readonly class LoginController
{
    #[Route('/login', name: 'login', methods: [Request::METHOD_POST])]
    public function __invoke(#[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(['email' => $user->email, 'role' => $user->role]);
    }
}
