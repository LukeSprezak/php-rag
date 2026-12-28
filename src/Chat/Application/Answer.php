<?php

declare(strict_types=1);

namespace App\Chat\Application;

use App\Knowledge\Application\FoundChunk;

final readonly class Answer
{
    /**
     * @param list<FoundChunk> $sources
     * @param iterable<string> $text    kolejne kawałki odpowiedzi
     */
    public function __construct(
        public array $sources,
        public iterable $text,
    ) {
    }
}
