<?php

declare(strict_types=1);

namespace App\Knowledge\Application\Service;

use App\Knowledge\Application\Dto\FoundChunkDto;
use Symfony\AI\Store\Document\VectorDocumentInterface;
use Symfony\AI\Store\Document\VectorizerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;

final readonly class SearchChunks
{
    private const int LIMIT = 5;
    private const int CANDIDATES = 20;
    private const int RRF_K = 2;
    // Cosine distance measured for embeddinggemma-2:270m. Measure it again after a change of the embedding model.
    private const float MAX_DISTANCE_WITHOUT_TERMS = 0.25;

    // ts_rank ignores word frequency, so without this list "jest" would weigh as much as "wypowiedzenia".
    private const array STOP_WORDS = [
        'a', 'aby', 'albo', 'ale', 'bez', 'być', 'by', 'był', 'była', 'było', 'były', 'co', 'czy', 'dla', 'do',
        'gdy', 'gdzie', 'go', 'i', 'ich', 'ile', 'im', 'jak', 'jaka', 'jaki', 'jakich', 'jakie', 'jakiego', 'jakiej',
        'jego', 'jej', 'jest', 'kiedy', 'kto', 'która', 'ktora', 'które', 'ktore', 'który', 'ktory', 'lub', 'ma', 'mi',
        'mnie', 'może', 'moze', 'można', 'mozna', 'na', 'nad', 'nie', 'o', 'od', 'oraz', 'po', 'pod', 'przez', 'przy',
        'są', 'sa', 'się', 'sie', 'ta', 'tak', 'te', 'tego', 'tej', 'ten', 'to', 'tym', 'u', 'w', 'we', 'z', 'za', 'ze', 'że',
    ];

    // Everyday words that the documents do not use. The key is added to the question when a word starts with one of the stems.
    private const array SYNONYMS = [
        'miesięczna opłata' => ['tańsz', 'tani', 'droż', 'drog', 'cena', 'ceny', 'cenę', 'koszt'],
    ];

    public function __construct(
        #[Autowire(service: 'ai.vectorizer.default')]
        private VectorizerInterface $vectorizer,
        private ChunkStore $chunks,
    ) {
    }

    /**
     * @return list<FoundChunkDto> most relevant first
     */
    public function __invoke(string $question): array
    {
        $question = $this->withSynonyms($question);
        $terms = $this->terms($question);

        $byVector = $this->chunks->findByVector($this->vectorizer->vectorize($question), self::CANDIDATES);
        $byText = [] === $terms ? [] : $this->chunks->findByTerms($terms, self::CANDIDATES);

        if ($this->isOffTopic($byVector, $byText)) {
            return [];
        }

        return array_map(static function (VectorDocumentInterface $chunk): FoundChunkDto {
            $metadata = $chunk->getMetadata();

            return new FoundChunkDto(
                Uuid::fromString($metadata['document_id']),
                $metadata['filename'],
                $metadata['page'],
                $metadata->getText(),
            );
        }, \array_slice($this->fuse($byVector, $byText), 0, self::LIMIT));
    }

    /**
     * True when no word of the question is in the documents and the closest fragment is far from the question.
     *
     * @param list<VectorDocumentInterface> $byVector closest first
     * @param list<VectorDocumentInterface> $byText
     */
    private function isOffTopic(array $byVector, array $byText): bool
    {
        return [] === $byText && [] !== $byVector && $byVector[0]->getScore() > self::MAX_DISTANCE_WITHOUT_TERMS;
    }

    private function withSynonyms(string $question): string
    {
        foreach (self::SYNONYMS as $synonym => $stems) {
            if (1 === preg_match('/(?<!\p{L})(?:'.implode('|', $stems).')/iu', $question)) {
                $question .= ' '.$synonym;
            }
        }

        return $question;
    }

    /**
     * @return list<string>
     */
    private function terms(string $question): array
    {
        $words = $question
                |> mb_strtolower(...)
                |> (static fn($x) => preg_split('/\s+/u', $x))
                |> (static fn($x) => array_map(static fn(string $word): string => preg_replace('/^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$/u', '', $word), $x,));

        return array_diff($words, self::STOP_WORDS, [''])
                |> array_unique(...)
                |> array_values(...);
    }

    /**
     * Reciprocal Rank Fusion: combines ranks, because vector distance and ts_rank use different scales.
     *
     * @param list<VectorDocumentInterface> $byVector
     * @param list<VectorDocumentInterface> $byText
     *
     * @return list<VectorDocumentInterface>
     */
    private function fuse(array $byVector, array $byText): array
    {
        $scores = [];
        $chunks = [];

        foreach ([$byVector, $byText] as $ranking) {
            foreach ($ranking as $position => $chunk) {
                $id = $chunk->getId();
                $scores[$id] = ($scores[$id] ?? 0) + 1 / (self::RRF_K + $position + 1);
                $chunks[$id] = $chunk;
            }
        }

        arsort($scores);

        return array_map(static fn (string $id): VectorDocumentInterface => $chunks[$id], array_keys($scores));
    }
}
