<?php

declare(strict_types=1);

namespace App\Chat\Infrastructure\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class AskQuestionRequest
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 1000)]
        public string $question,
    ) {
    }
}
