<?php

declare(strict_types=1);

namespace App\Tests\Integration\Chat;

use App\Identity\Domain\Enum\UserRole;
use App\Identity\Domain\Model\User;
use App\Knowledge\Application\Service\ChunkStore;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\AI\Agent\MockAgent;
use Symfony\AI\Platform\Exception\RuntimeException as PlatformException;
use Symfony\AI\Platform\Result\Stream\Delta\TextDelta;
use Symfony\AI\Platform\Result\StreamResult;
use Symfony\AI\Platform\Vector\Vector;
use Symfony\AI\Store\Document\Metadata;
use Symfony\AI\Store\Document\VectorDocument;
use Symfony\AI\Store\Document\VectorizerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

final class AskQuestionControllerTest extends WebTestCase
{
    private const string PROMPT = "Fragmenty dokumentów:\n\n[regulamin]\nTermin wynosi 10 dni.\n\nPytanie: Jaki jest termin?";

    private KernelBrowser $client;
    private MockAgent $agent;
    private ?\Throwable $searchFailure = null;

    #[\Override]
    protected function setUp(): void
    {
        $this->client = self::createClient();
        // The replaced services must stay for all requests of a test.
        $this->client->disableReboot();
        self::getContainer()->get(Connection::class)->executeStatement('TRUNCATE app_user, answer_statistics');

        $this->agent = new MockAgent([self::PROMPT => static fn (): StreamResult => new StreamResult((static function (): \Generator {
            yield new TextDelta('10 dni');
        })())]);
        self::getContainer()->set('ai.agent.chat', $this->agent);

        $vectorizer = $this->createStub(VectorizerInterface::class);
        $vectorizer->method('vectorize')->willReturnCallback(fn (): Vector => null === $this->searchFailure ? new Vector([1.0]) : throw $this->searchFailure);
        self::getContainer()->set('ai.vectorizer.default', $vectorizer);

        $chunks = $this->createStub(ChunkStore::class);
        $chunks->method('findByTerms')->willReturn([]);
        $chunks->method('findByVector')->willReturn([new VectorDocument('chunk', new Vector([1.0]), new Metadata([
            'document_id' => '01a2c851-bedc-700b-af69-be2d6e3b267e',
            'filename' => 'regulamin.pdf',
            'page' => 1,
            Metadata::KEY_TEXT => 'Termin wynosi 10 dni.',
        ]))]);
        self::getContainer()->set(ChunkStore::class, $chunks);
    }

    public function testUserDoesNotGetTheHistoryOfAnotherUser(): void
    {
        $chatId = new UuidV7();
        $owner = $this->saveUser('anna@example.com');
        $other = $this->saveUser('jan@example.com');

        self::assertSame(1, $this->messagesSentToTheModel($owner, $chatId));
        self::assertSame(3, $this->messagesSentToTheModel($owner, $chatId));
        self::assertSame(1, $this->messagesSentToTheModel($other, $chatId));
    }

    public function testUserCanAskTenQuestionsPerMinute(): void
    {
        $user = $this->saveUser('anna@example.com');

        for ($question = 1; $question <= 10; ++$question) {
            $this->messagesSentToTheModel($user, new UuidV7());
        }

        $this->ask($user, new UuidV7());
        self::assertResponseStatusCodeSame(429);
        self::assertResponseHasHeader('Retry-After');
        self::assertSame(10, $this->agent->getCallCount());

        $this->ask($this->saveUser('jan@example.com'), new UuidV7());
        self::assertResponseIsSuccessful();
    }

    public function testAnswerIsSavedInTheStatistics(): void
    {
        $this->ask($this->saveUser('anna@example.com'), new UuidV7());

        self::assertSame(['answered'], $this->savedOutcomes());
    }

    public function testModelFailureIsSavedInTheStatistics(): void
    {
        $this->agent->addResponse(self::PROMPT, static fn (): StreamResult => new StreamResult((static function (): \Generator {
            yield new TextDelta('10');

            throw new \RuntimeException('Ollama is down.');
        })()));

        $this->ask($this->saveUser('anna@example.com'), new UuidV7());

        self::assertStringContainsString('event: error', $this->client->getInternalResponse()->getContent());
        self::assertSame(['failed'], $this->savedOutcomes());
    }

    public function testUnavailableModelDuringSearchIsReported(): void
    {
        $this->searchFailure = new PlatformException('Cannot connect to the Ollama API.');

        $this->ask($this->saveUser('anna@example.com'), new UuidV7());

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Model jest teraz niedostępny.', $this->client->getInternalResponse()->getContent());
        self::assertSame(['failed'], $this->savedOutcomes());
    }

    public function testUnavailableModelDuringAnswerIsReported(): void
    {
        $this->agent->addResponse(self::PROMPT, static fn (): StreamResult => throw new PlatformException('Cannot connect to the Ollama API.'));

        $this->ask($this->saveUser('anna@example.com'), new UuidV7());

        self::assertStringContainsString('Model jest teraz niedostępny.', $this->client->getInternalResponse()->getContent());
        self::assertSame(['failed'], $this->savedOutcomes());
    }

    /**
     * @return list<string>
     */
    private function savedOutcomes(): array
    {
        return self::getContainer()->get(Connection::class)->fetchFirstColumn('SELECT outcome FROM answer_statistics');
    }

    private function messagesSentToTheModel(User $user, UuidV7 $chatId): int
    {
        $this->ask($user, $chatId);
        self::assertResponseIsSuccessful();

        return \count($this->agent->getLastCall()['messages']->getMessages());
    }

    private function ask(User $user, UuidV7 $chatId): void
    {
        $this->client->loginUser($user);
        $this->client->jsonRequest('POST', "/chats/$chatId/messages", ['question' => 'Jaki jest termin?']);
    }

    private function saveUser(string $email): User
    {
        $user = new User(Uuid::v7(), $email, UserRole::Reader);
        $user->changePassword('unused');

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }
}
