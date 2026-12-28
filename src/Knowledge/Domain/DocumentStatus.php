<?php

declare(strict_types=1);

namespace App\Knowledge\Domain;

enum DocumentStatus: string
{
    case Uploaded = 'uploaded';
    case Processing = 'processing';
    case Ready = 'ready';
    case Failed = 'failed';
}
