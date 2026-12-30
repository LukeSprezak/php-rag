<?php

declare(strict_types=1);

namespace App\Knowledge\Domain\Service;

use Symfony\Component\Uid\Uuid;

interface DocumentStorage
{
    public function store(Uuid $id, string $sourcePath): void;

    public function remove(Uuid $id): void;

    public function path(Uuid $id): string;
}
