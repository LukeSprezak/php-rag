<?php

declare(strict_types=1);

namespace App\Tests\Integration\Chat;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Process\Process;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Checks the retry settings from http_client.yaml against a real server.
 */
final class OllamaRetryTest extends KernelTestCase
{
    // Sends one prepared response for each connection and prints a line for each connection.
    private const string SERVER = <<<'PHP'
        $server = stream_socket_server('tcp://127.0.0.1:0');
        echo stream_socket_get_name($server, false), "\n";
        foreach (array_slice($argv, 1) as $response) {
            $connection = stream_socket_accept($server, 10);
            echo "connection\n";
            fread($connection, 8192);
            fwrite($connection, $response);
            fclose($connection);
        }
        PHP;

    private Process $server;

    #[\Override]
    protected function tearDown(): void
    {
        $this->server->stop(0);

        parent::tearDown();
    }

    public function testFailedConnectionIsRetried(): void
    {
        $url = $this->startServer('', "HTTP/1.1 200 OK\r\nContent-Length: 2\r\nConnection: close\r\n\r\nok");

        self::assertSame('ok', $this->client()->request('POST', $url)->getContent());
        self::assertSame(2, $this->connections());
    }

    public function testStartedAnswerIsNotRepeated(): void
    {
        $started = "HTTP/1.1 200 OK\r\nContent-Length: 100\r\nConnection: close\r\n\r\nTermin";
        $client = $this->client();
        $text = '';

        try {
            foreach ($client->stream($client->request('POST', $this->startServer($started, $started))) as $chunk) {
                $text .= $chunk->getContent();
            }
            self::fail('The broken answer was accepted.');
        } catch (TransportExceptionInterface) {
        }

        self::assertSame('Termin', $text);
        self::assertSame(1, $this->connections());
    }

    private function client(): HttpClientInterface
    {
        return self::getContainer()->get(HttpClientInterface::class);
    }

    private function startServer(string ...$responses): string
    {
        $this->server = new Process([\PHP_BINARY, '-r', self::SERVER, '--', ...$responses]);
        $this->server->start();
        $this->server->waitUntil(static fn (string $type, string $output): bool => str_contains($output, "\n"));

        return 'http://'.trim($this->server->getOutput());
    }

    private function connections(): int
    {
        return substr_count($this->server->getOutput(), 'connection');
    }
}
