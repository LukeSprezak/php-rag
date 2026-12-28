<?php

declare(strict_types=1);

namespace App\Knowledge\Infrastructure;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Uid\Uuid;

final class PdfStorage
{
    private const string DIRECTORY = '/data/documents';

    public function store(Uuid $id, string $sourcePath): void
    {
        (new Filesystem())->rename($sourcePath, $this->path($id));
    }

    public function path(Uuid $id): string
    {
        return self::DIRECTORY.'/'.$id.'.pdf';
    }
}
