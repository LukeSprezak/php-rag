<?php

declare(strict_types=1);

namespace App\Identity\Domain\Enum;

enum UserRole: string
{
    case Reader = 'ROLE_READER';
    case Editor = 'ROLE_EDITOR';
}
