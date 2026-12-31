<?php

declare(strict_types=1);

namespace App\Chat\UI\Http;

use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

final class ConversationKey
{
    /**
     * The browser chooses the chat id, so the id alone must not open a conversation of another user.
     * The key keeps the time of the chat id, and a hash of both ids replaces the random bits.
     */
    public static function forUser(UuidV7 $chatId, Uuid $userId): UuidV7
    {
        $key = substr($chatId->toBinary(), 0, 6).substr(hash('sha256', $chatId->toBinary().$userId->toBinary(), true), 0, 10);
        $key[6] = \chr(\ord($key[6]) & 0x0F | 0x70);
        $key[8] = \chr(\ord($key[8]) & 0x3F | 0x80);

        return UuidV7::fromBinary($key);
    }
}
