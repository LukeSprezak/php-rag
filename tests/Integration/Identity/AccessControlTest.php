<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity;

use App\Identity\Domain\Enum\UserRole;
use App\Identity\Domain\Model\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class AccessControlTest extends WebTestCase
{
    private const string DOCUMENT = '/documents/01a2c851-bedc-700b-af69-be2d6e3b267e';

    private KernelBrowser $client;

    #[\Override]
    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::getContainer()->get(Connection::class)->executeStatement('TRUNCATE app_user, document');
    }

    public function testAnonymousUserIsRejected(): void
    {
        self::assertSame(401, $this->statusOf('GET', '/me'));
        self::assertSame(401, $this->statusOf('GET', '/documents'));
        self::assertSame(401, $this->statusOf('POST', '/documents'));
        self::assertSame(401, $this->statusOf('DELETE', self::DOCUMENT));
        self::assertSame(401, $this->statusOf('POST', self::DOCUMENT.'/reindex'));
        self::assertSame(401, $this->statusOf('POST', '/chats/01a2c851-bedc-700b-af69-be2d6e3b267e/messages'));
    }

    public function testReaderCannotChangeDocuments(): void
    {
        $this->client->loginUser($this->saveUser(UserRole::Reader));

        self::assertSame(200, $this->statusOf('GET', '/documents'));
        self::assertSame(403, $this->statusOf('POST', '/documents'));
        self::assertSame(403, $this->statusOf('DELETE', self::DOCUMENT));
        self::assertSame(403, $this->statusOf('POST', self::DOCUMENT.'/reindex'));
    }

    public function testEditorCanChangeDocuments(): void
    {
        $this->client->loginUser($this->saveUser(UserRole::Editor));

        // The requests pass the access check and fail later: there is no file and no such document.
        self::assertSame(200, $this->statusOf('GET', '/documents'));
        self::assertSame(422, $this->statusOf('POST', '/documents'));
        self::assertSame(404, $this->statusOf('DELETE', self::DOCUMENT));
        self::assertSame(404, $this->statusOf('POST', self::DOCUMENT.'/reindex'));
    }

    public function testUserLogsInWithPassword(): void
    {
        $this->saveUser(UserRole::Reader);

        $this->client->jsonRequest('POST', '/login', ['email' => 'anna@example.com', 'password' => 'correct']);

        self::assertResponseIsSuccessful();
        self::assertSame('{"email":"anna@example.com","role":"ROLE_READER"}', $this->client->getResponse()->getContent());
        self::assertSame(200, $this->statusOf('GET', '/me'));
        self::assertSame('{"email":"anna@example.com","role":"ROLE_READER"}', $this->client->getResponse()->getContent());
    }

    public function testWrongPasswordIsRejected(): void
    {
        $this->saveUser(UserRole::Reader);

        $this->client->jsonRequest('POST', '/login', ['email' => 'anna@example.com', 'password' => 'wrong']);

        self::assertResponseStatusCodeSame(401);
        self::assertSame(401, $this->statusOf('GET', '/documents'));
    }

    private function statusOf(string $method, string $uri): int
    {
        $this->client->request($method, $uri, server: ['HTTP_ACCEPT' => 'application/json']);

        return $this->client->getResponse()->getStatusCode();
    }

    private function saveUser(UserRole $role): User
    {
        $user = new User(Uuid::v7(), 'anna@example.com', $role);
        $user->changePassword(self::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, 'correct'));

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }
}
