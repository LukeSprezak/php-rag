<?php

declare(strict_types=1);

namespace App\Tests\Knowledge\Application\Service;

use App\Knowledge\Application\Dto\FoundChunkDto;
use App\Knowledge\Application\Service\ChunkStore;
use App\Knowledge\Application\Service\SearchChunks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Platform\Vector\Vector;
use Symfony\AI\Store\Document\Metadata;
use Symfony\AI\Store\Document\VectorDocument;
use Symfony\AI\Store\Document\VectorizerInterface;

final class SearchChunksTest extends TestCase
{
    /**
     * @param list<string> $byVector
     * @param list<string> $byTerms
     * @param list<string> $expected
     */
    #[DataProvider('rankings')]
    public function testRankingsAreFused(array $byVector, array $byTerms, array $expected): void
    {
        $store = $this->createStub(ChunkStore::class);
        $store->method('findByVector')->willReturn(array_map($this->chunk(...), $byVector));
        $store->method('findByTerms')->willReturn(array_map($this->chunk(...), $byTerms));

        $found = $this->searchChunks($store)('termin płatności');

        self::assertSame($expected, array_map(static fn (FoundChunkDto $chunk): string => $chunk->text, $found));
    }

    /**
     * @return iterable<string, array{list<string>, list<string>, list<string>}>
     */
    public static function rankings(): iterable
    {
        yield 'a chunk from both rankings wins' => [['a', 'b'], ['b', 'c'], ['b', 'a', 'c']];
        yield 'the first place in one ranking beats low places in both' => [
            ['first', 'v2', 'v3', 'v4', 'low1', 'low2', 'low3'],
            ['t1', 't2', 't3', 'low1', 'low2', 'low3'],
            ['first', 't1', 'low1', 'low2', 'v2'],
        ];
        yield 'a chunk from both rankings is returned once' => [['a'], ['a'], ['a']];
        yield 'at most five chunks are returned' => [['a', 'b', 'c', 'd', 'e', 'f'], [], ['a', 'b', 'c', 'd', 'e']];
    }

    public function testStopWordsAreNotSearchedAsText(): void
    {
        $store = $this->createMock(ChunkStore::class);
        $store->method('findByVector')->willReturn([]);
        $store->expects($this->never())->method('findByTerms');

        $this->searchChunks($store)('Co to jest?');
    }

    /**
     * @param list<string> $expectedTerms
     */
    #[DataProvider('questions')]
    public function testSynonymsAreAddedToBothSearches(string $question, string $expectedText, array $expectedTerms): void
    {
        $vectorizer = $this->createMock(VectorizerInterface::class);
        $vectorizer->expects($this->once())->method('vectorize')->with($expectedText)->willReturn(new Vector([1.0]));
        $store = $this->createMock(ChunkStore::class);
        $store->method('findByVector')->willReturn([]);
        $store->expects($this->once())->method('findByTerms')->with($expectedTerms)->willReturn([]);

        new SearchChunks($vectorizer, $store)($question);
    }

    /**
     * @return iterable<string, array{string, string, list<string>}>
     */
    public static function questions(): iterable
    {
        yield 'a word about the price' => ['Która usługa jest Tańsza?', 'Która usługa jest Tańsza? miesięczna opłata', ['usługa', 'tańsza', 'miesięczna', 'opłata']];
        yield 'no such word' => ['Jaki jest termin płatności?', 'Jaki jest termin płatności?', ['termin', 'płatności']];
        yield 'a stem inside another word' => ['Kiedy jest scena?', 'Kiedy jest scena?', ['scena']];
    }

    /**
     * @param list<string> $byTerms
     * @param list<string> $expected
     */
    #[DataProvider('distances')]
    public function testQuestionsFarFromTheDocumentsFindNothing(float $distance, array $byTerms, array $expected): void
    {
        $store = $this->createStub(ChunkStore::class);
        $store->method('findByVector')->willReturn([$this->chunk('a', $distance)]);
        $store->method('findByTerms')->willReturn(array_map($this->chunk(...), $byTerms));

        self::assertSame($expected, array_column($this->searchChunks($store)('Opowiedz dowcip.'), 'text'));
    }

    /**
     * @return iterable<string, array{float, list<string>, list<string>}>
     */
    public static function distances(): iterable
    {
        yield 'far and without common words' => [0.26, [], []];
        yield 'close and without common words' => [0.24, [], ['a']];
        yield 'far and with common words' => [0.4, ['a'], ['a']];
    }

    private function searchChunks(ChunkStore $store): SearchChunks
    {
        $vectorizer = $this->createStub(VectorizerInterface::class);
        $vectorizer->method('vectorize')->willReturn(new Vector([1.0]));

        return new SearchChunks($vectorizer, $store);
    }

    private function chunk(string $id, ?float $score = null): VectorDocument
    {
        return new VectorDocument($id, new Vector([1.0]), new Metadata([
            'document_id' => '01a2c851-bedc-700b-af69-be2d6e3b267e',
            'filename' => 'regulamin.pdf',
            'page' => 1,
            Metadata::KEY_TEXT => $id,
        ]), $score);
    }
}
