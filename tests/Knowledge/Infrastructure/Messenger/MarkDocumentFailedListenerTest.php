<?php

declare(strict_types=1);

namespace App\Tests\Knowledge\Infrastructure\Messenger;

use App\Knowledge\Application\UseCase\Command\IndexDocument\IndexDocumentCommand;
use App\Knowledge\Domain\Enum\DocumentStatus;
use App\Knowledge\Domain\Model\Document;
use App\Knowledge\Domain\Repository\DocumentRepositoryInterface;
use App\Knowledge\Infrastructure\Messenger\MarkDocumentFailedListener;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\ObjectManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Uid\Uuid;

final class MarkDocumentFailedListenerTest extends TestCase
{
    private Document $document;

    /** @var list<string> calls in order: reset, find, save */
    private array $calls = [];

    #[\Override]
    protected function setUp(): void
    {
        $this->document = new Document(Uuid::v7(), 'regulamin.pdf', new \DateTimeImmutable('2026-12-31'));
        $this->document->startProcessing();
    }

    public function testDocumentIsMarkedAsFailedAfterTheLastAttempt(): void
    {
        $this->handle($this->event(new IndexDocumentCommand($this->document->id)), $this->document);

        // A database error closes the entity manager, so the reset must come first.
        self::assertSame(['reset', 'find', 'save'], $this->calls);
        self::assertSame(DocumentStatus::Failed, $this->document->status);
        self::assertSame('Processing failed, please try again later.', $this->document->failureReason);
    }

    public function testNothingHappensBeforeARetry(): void
    {
        $event = $this->event(new IndexDocumentCommand($this->document->id));
        $event->setForRetry();

        $this->handle($event, $this->document);

        self::assertSame([], $this->calls);
        self::assertSame(DocumentStatus::Processing, $this->document->status);
    }

    public function testOtherMessagesAreIgnored(): void
    {
        $this->handle($this->event(new \stdClass()), $this->document);

        self::assertSame([], $this->calls);
    }

    public function testMissingDocumentIsIgnored(): void
    {
        $this->handle($this->event(new IndexDocumentCommand($this->document->id)), null);

        self::assertSame(['reset', 'find'], $this->calls);
    }

    private function handle(WorkerMessageFailedEvent $event, ?Document $found): void
    {
        $doctrine = $this->createStub(ManagerRegistry::class);
        $doctrine->method('resetManager')->willReturnCallback(function (): ObjectManager {
            $this->calls[] = 'reset';

            return $this->createStub(ObjectManager::class);
        });

        $documents = $this->createStub(DocumentRepositoryInterface::class);
        $documents->method('find')->willReturnCallback(function () use ($found): ?Document {
            $this->calls[] = 'find';

            return $found;
        });
        $documents->method('save')->willReturnCallback(function (): void {
            $this->calls[] = 'save';
        });

        (new MarkDocumentFailedListener($doctrine, $documents))($event);
    }

    private function event(object $message): WorkerMessageFailedEvent
    {
        return new WorkerMessageFailedEvent(new Envelope($message), 'async', new \RuntimeException('Ollama is down.'));
    }
}
