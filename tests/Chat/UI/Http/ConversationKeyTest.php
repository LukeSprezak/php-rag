<?php

declare(strict_types=1);

namespace App\Tests\Chat\UI\Http;

use App\Chat\UI\Http\ConversationKey;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

final class ConversationKeyTest extends TestCase
{
    public function testSameUserGetsTheSameKey(): void
    {
        $chatId = new UuidV7();
        $userId = Uuid::v7();

        $key = ConversationKey::forUser($chatId, $userId);

        self::assertEquals($key, ConversationKey::forUser($chatId, $userId));
        self::assertTrue(UuidV7::isValid($key->toRfc4122()));
        self::assertSame($chatId->getDateTime()->format('Uv'), $key->getDateTime()->format('Uv'));
    }

    public function testOtherUserGetsAnotherKey(): void
    {
        $chatId = new UuidV7();

        self::assertNotEquals(ConversationKey::forUser($chatId, Uuid::v7()), ConversationKey::forUser($chatId, Uuid::v7()));
    }

    public function testOtherChatGetsAnotherKey(): void
    {
        $userId = Uuid::v7();

        self::assertNotEquals(ConversationKey::forUser(new UuidV7(), $userId), ConversationKey::forUser(new UuidV7(), $userId));
    }
}
