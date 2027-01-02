<?php

declare(strict_types=1);

namespace App\Tests\Chat\Application\Service;

use App\Chat\Application\Dto\AnswerMeasurement;
use App\Chat\Application\Enum\AnswerOutcome;
use App\Chat\Application\Service\AskQuestion;
use App\Knowledge\Application\Service\ChunkStore;
use App\Knowledge\Application\Service\SearchChunks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Agent\MessageStore\InMemoryMessageStore;
use Symfony\AI\Agent\MessageStore\MessageStoreInterface;
use Symfony\AI\Agent\MockAgent;
use Symfony\AI\Platform\FinishReason\FinishReason;
use Symfony\AI\Platform\FinishReason\FinishReasonCase;
use Symfony\AI\Platform\Metadata\StreamListener as MetadataListener;
use Symfony\AI\Platform\Result\Stream\Delta\MetadataDelta;
use Symfony\AI\Platform\Result\Stream\Delta\TextDelta;
use Symfony\AI\Platform\Result\StreamResult;
use Symfony\AI\Platform\TokenUsage\StreamListener as TokenUsageListener;
use Symfony\AI\Platform\TokenUsage\TokenUsage;
use Symfony\AI\Platform\Vector\Vector;
use Symfony\AI\Store\Document\Metadata;
use Symfony\AI\Store\Document\VectorDocument;
use Symfony\AI\Store\Document\VectorDocumentInterface;
use Symfony\AI\Store\Document\VectorizerInterface;
use Symfony\Component\Uid\UuidV7;

final class AskQuestionTest extends TestCase
{
    private const string QUESTION = 'Jaki jest termin płatności?';
    // MockAgent finds the response by the full text of the message.
    private const string PROMPT = "Fragmenty dokumentów:\n\n[regulamin]\nTermin wynosi 10 dni.\n\nPytanie: ".self::QUESTION;

    /**
     * @param list<string> $deltas
     */
    #[DataProvider('answers')]
    public function testAnswerIsPlainText(array $deltas, string $expected): void
    {
        $askQuestion = $this->askQuestion($this->agent($deltas), new InMemoryMessageStore(), [$this->chunk()]);

        $answer = $askQuestion(new UuidV7(), self::QUESTION, new AnswerMeasurement());

        self::assertSame($expected, implode('', iterator_to_array($answer->text, false)));
    }

    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function answers(): iterable
    {
        yield 'bold in one delta' => [['**10 dni**'], '10 dni'];
        yield 'bold mark split between deltas' => [['Termin to', ' *', '*', '10 dni', '**', '.'], 'Termin to 10 dni.'];
        yield 'code marks' => [['Polecenie `make', ' rollback`'], 'Polecenie make rollback'];
        yield 'multiplication' => [['3 *', ' 100 zł'], '3 * 100 zł'];
        yield 'asterisk at the end' => [['10 dni', '*'], '10 dni*'];
    }

    public function testFragmentsAreGroupedByDocumentOnlyInThePrompt(): void
    {
        $kurier = '01a2c851-bedc-700b-af69-be2d6e3b267e';
        $skrytka = '01a2c851-bedc-700b-af69-be2d6e3b267f';
        $prompt = "Fragmenty dokumentów:\n\n[kurier]\nA1\n\n[kurier]\nA2\n\n[skrytka]\nB1\n\nPytanie: ".self::QUESTION;
        $agent = new MockAgent([$prompt => new StreamResult((static fn (): \Generator => yield new TextDelta('10 dni'))())]);
        $askQuestion = $this->askQuestion($agent, new InMemoryMessageStore(), [
            $this->chunk('A1', $kurier, 'kurier.pdf'),
            $this->chunk('B1', $skrytka, 'skrytka.pdf'),
            $this->chunk('A2', $kurier, 'kurier.pdf'),
        ]);

        $answer = $askQuestion(new UuidV7(), self::QUESTION, new AnswerMeasurement());
        iterator_to_array($answer->text, false);

        self::assertSame(1, $agent->getCallCount());
        self::assertSame(['A1', 'B1', 'A2'], array_column($answer->sources, 'text'));
    }

    public function testHistoryIsSavedWithoutMarkdown(): void
    {
        $chatId = new UuidV7();
        $conversations = new InMemoryMessageStore();
        $askQuestion = $this->askQuestion($this->agent(['*', '*10 dni**']), $conversations, [$this->chunk()]);

        iterator_to_array($askQuestion($chatId, self::QUESTION, new AnswerMeasurement())->text, false);

        [$question, $answer] = $conversations->load($chatId)->getMessages();
        self::assertSame(self::QUESTION, $question->asText());
        self::assertSame('10 dni', $answer->asText());
    }

    public function testAgentIsNotCalledWithoutChunks(): void
    {
        $measurement = new AnswerMeasurement();
        $agent = new MockAgent();
        $askQuestion = $this->askQuestion($agent, new InMemoryMessageStore(), []);

        $answer = $askQuestion(new UuidV7(), self::QUESTION, $measurement);

        self::assertSame([AskQuestion::NOT_FOUND], iterator_to_array($answer->text, false));
        self::assertSame(0, $agent->getCallCount());
        self::assertSame(AnswerOutcome::NotFound, $measurement->outcome);
    }

    public function testTokensAndTruncationAreMeasured(): void
    {
        $measurement = new AnswerMeasurement();
        $agent = $this->agent(['Termin'], new TokenUsage(promptTokens: 700, completionTokens: 500), new MetadataDelta('finish_reason', new FinishReason(FinishReasonCase::LENGTH, 'length')));

        $answer = $this->askQuestion($agent, new InMemoryMessageStore(), [$this->chunk()])(new UuidV7(), self::QUESTION, $measurement);
        self::assertSame(AnswerOutcome::Failed, $measurement->outcome);
        iterator_to_array($answer->text, false);

        self::assertSame(AnswerOutcome::Answered, $measurement->outcome);
        self::assertSame(700, $measurement->promptTokens);
        self::assertSame(500, $measurement->completionTokens);
        self::assertTrue($measurement->truncated);
        self::assertNotNull($measurement->firstTextMs);
    }

    public function testRefusalOfTheModelIsNotFound(): void
    {
        $measurement = new AnswerMeasurement();
        $answer = $this->askQuestion($this->agent([AskQuestion::NOT_FOUND]), new InMemoryMessageStore(), [$this->chunk()])(new UuidV7(), self::QUESTION, $measurement);
        iterator_to_array($answer->text, false);

        self::assertSame(AnswerOutcome::NotFound, $measurement->outcome);
    }

    /**
     * @param list<VectorDocumentInterface> $chunks
     */
    private function askQuestion(MockAgent $agent, MessageStoreInterface $conversations, array $chunks): AskQuestion
    {
        $vectorizer = $this->createStub(VectorizerInterface::class);
        $vectorizer->method('vectorize')->willReturn(new Vector([1.0]));

        $store = $this->createStub(ChunkStore::class);
        $store->method('findByVector')->willReturn($chunks);
        $store->method('findByTerms')->willReturn([]);

        return new AskQuestion(new SearchChunks($vectorizer, $store), $agent, $conversations);
    }

    /**
     * @param list<string> $deltas
     */
    private function agent(array $deltas, TokenUsage|MetadataDelta ...$metadata): MockAgent
    {
        return new MockAgent([self::PROMPT => new StreamResult((static function () use ($deltas, $metadata): \Generator {
            foreach ($deltas as $delta) {
                yield new TextDelta($delta);
            }
            yield from $metadata;
        })(), [new MetadataListener(), new TokenUsageListener()])]);
    }

    private function chunk(
        string $text = 'Termin wynosi 10 dni.',
        string $documentId = '01a2c851-bedc-700b-af69-be2d6e3b267e',
        string $filename = 'regulamin.pdf',
    ): VectorDocument {
        return new VectorDocument($text, new Vector([1.0]), new Metadata([
            'document_id' => $documentId,
            'filename' => $filename,
            'page' => 1,
            Metadata::KEY_TEXT => $text,
        ]));
    }
}
