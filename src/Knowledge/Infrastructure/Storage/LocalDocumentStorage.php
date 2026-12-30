<?php

declare(strict_types=1);

namespace App\Knowledge\Infrastructure\Storage;

use App\Knowledge\Domain\Service\DocumentStorage;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Uid\Uuid;

final class LocalDocumentStorage implements DocumentStorage
{
    private const string DIRECTORY = '/data/documents';

    #[\Override]
    public function store(Uuid $id, string $sourcePath): void
    {
        (new Filesystem())->rename($sourcePath, $this->path($id));
    }

    #[\Override]
    public function remove(Uuid $id): void
    {
        (new Filesystem())->remove($this->path($id));
    }

    #[\Override]
    public function path(Uuid $id): string
    {
        return self::DIRECTORY.'/'.$id.'.pdf';
    }
}
