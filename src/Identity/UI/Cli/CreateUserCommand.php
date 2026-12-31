<?php

declare(strict_types=1);

namespace App\Identity\UI\Cli;

use App\Identity\Domain\Enum\UserRole;
use App\Identity\Domain\Model\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

#[AsCommand('app:user:create', 'Creates a user who can log in to the chat.')]
final readonly class CreateUserCommand
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Email used to log in')] string $email,
        #[Argument('ROLE_READER asks questions, ROLE_EDITOR also changes documents')] UserRole $role,
    ): int {
        $user = new User(Uuid::v7(), $email, $role);
        $user->changePassword($this->passwordHasher->hashPassword($user, $io->askHidden('Password')));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(\sprintf('User %s created.', $email));

        return Command::SUCCESS;
    }
}
