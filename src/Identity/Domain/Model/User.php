<?php

declare(strict_types=1);

namespace App\Identity\Domain\Model;

use App\Identity\Domain\Enum\UserRole;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'app_user')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Column]
    private string $password;

    public function __construct(
        #[ORM\Id, ORM\Column(type: 'uuid')]
        private(set) Uuid $id,
        #[ORM\Column(unique: true)]
        private(set) string $email,
        #[ORM\Column(enumType: UserRole::class)]
        private(set) UserRole $role,
    ) {
    }

    public function changePassword(string $hash): void
    {
        $this->password = $hash;
    }

    #[\Override]
    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    #[\Override]
    public function getRoles(): array
    {
        return [$this->role->value];
    }

    #[\Override]
    public function getPassword(): string
    {
        return $this->password;
    }
}
