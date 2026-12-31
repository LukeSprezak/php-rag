<?php

declare(strict_types=1);

namespace App\Chat\Application\Enum;

enum AnswerOutcome: string
{
    case Answered = 'answered';
    case NotFound = 'not_found';
    case Failed = 'failed';
}
