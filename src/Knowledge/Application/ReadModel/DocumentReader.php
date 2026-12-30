<?php

declare(strict_types=1);

namespace App\Knowledge\Application\ReadModel;

use App\Knowledge\Application\Dto\DocumentDto;

interface DocumentReader
{
    /**
     * @return list<DocumentDto> newest first
     */
    public function findAll(): array;
}
