<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Tests\Support;

use Kitze\GifsSo\Exception\GifsApiException;
use Kitze\GifsSo\Transport\TransportInterface;
use Kitze\GifsSo\Transport\TransportResponse;
use RuntimeException;

final class FakeTransport implements TransportInterface
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, timeout: float}> */
    public array $requests = [];

    /** @var list<TransportResponse|GifsApiException> */
    private array $queue = [];

    public function queueResponse(TransportResponse $response): void
    {
        $this->queue[] = $response;
    }

    /**
     * @param array<mixed>          $payload
     * @param array<string, string> $headers
     */
    public function queueJson(array $payload, int $statusCode = 200, array $headers = []): void
    {
        $json = json_encode($payload, JSON_THROW_ON_ERROR);
        $this->queueResponse(new TransportResponse($statusCode, $json, $headers));
    }

    public function queueException(GifsApiException $exception): void
    {
        $this->queue[] = $exception;
    }

    /**
     * @param array<string, string> $headers
     */
    public function request(
        string $method,
        string $url,
        array $headers = [],
        float $timeout = 10.0,
    ): TransportResponse {
        $this->requests[] = [
            'method' => $method,
            'url' => $url,
            'headers' => $headers,
            'timeout' => $timeout,
        ];

        if ($this->queue === []) {
            throw new RuntimeException('FakeTransport queue is empty.');
        }

        $next = array_shift($this->queue);
        if ($next instanceof GifsApiException) {
            throw $next;
        }

        return $next;
    }

    /**
     * @return array{method: string, url: string, headers: array<string, string>, timeout: float}
     */
    public function lastRequest(): array
    {
        $count = count($this->requests);
        if ($count === 0) {
            throw new RuntimeException('No requests were recorded.');
        }

        return $this->requests[$count - 1];
    }
}
