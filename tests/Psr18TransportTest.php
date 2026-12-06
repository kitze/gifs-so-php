<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Tests;

use Kitze\GifsSo\Exception\GifsApiException;
use Kitze\GifsSo\GifsClient;
use Kitze\GifsSo\Tests\Support\InMemoryPsr7Request;
use Kitze\GifsSo\Transport\CurlTransport;
use Kitze\GifsSo\Transport\Psr18Transport;
use Kitze\GifsSo\Transport\TransportResponse;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

final class Psr18TransportTest extends TestCase
{
    public function testForwardsRequestsHeadersAndNormalizesResponse(): void
    {
        $capturedRequest = null;

        $stream = $this->createMock(StreamInterface::class);
        $stream->method('__toString')->willReturn('{"ok":true,"service":"gifs.so-laravel-rust"}');

        $psrResponse = $this->createMock(ResponseInterface::class);
        $psrResponse->method('getStatusCode')->willReturn(200);
        $psrResponse->method('getBody')->willReturn($stream);
        $psrResponse->method('getHeaders')->willReturn([
            'Content-Type' => ['application/json'],
            'X-Custom-Header' => ['abc'],
        ]);
        $psrResponse->method('getHeaderLine')->willReturnCallback(
            static fn (string $name): string => match ($name) {
                'Content-Type' => 'application/json',
                'X-Custom-Header' => 'abc',
                default => '',
            },
        );

        $psrClient = $this->createMock(ClientInterface::class);
        $psrClient->expects(self::once())
            ->method('sendRequest')
            ->willReturnCallback(static function (RequestInterface $request) use (&$capturedRequest, $psrResponse): ResponseInterface {
                $capturedRequest = $request;

                return $psrResponse;
            });

        $request = new InMemoryPsr7Request('GET', 'https://gifs.so/api/health');

        $factory = $this->createMock(RequestFactoryInterface::class);
        $factory->expects(self::once())
            ->method('createRequest')
            ->with('GET', 'https://gifs.so/api/health')
            ->willReturn($request);

        $transport = new Psr18Transport($psrClient, $factory);
        $client = new GifsClient(apiKey: 'gifs_psr_key', transport: $transport);

        $health = $client->health();

        self::assertSame(['ok' => true, 'service' => 'gifs.so-laravel-rust'], $health);
        self::assertInstanceOf(InMemoryPsr7Request::class, $capturedRequest);
        self::assertSame('gifs_psr_key', $capturedRequest->getHeaderLine('x-api-key'));
        self::assertSame('application/json', $capturedRequest->getHeaderLine('Accept'));
        self::assertSame(CurlTransport::DEFAULT_USER_AGENT, $capturedRequest->getHeaderLine('User-Agent'));
    }

    public function testWrapsPsr18ClientExceptionInGifsApiException(): void
    {
        $psrException = new class('Connection timed out') extends RuntimeException implements ClientExceptionInterface {
        };

        $psrClient = $this->createMock(ClientInterface::class);
        $psrClient->method('sendRequest')->willThrowException($psrException);

        $factory = $this->createMock(RequestFactoryInterface::class);
        $factory->method('createRequest')->willReturn(new InMemoryPsr7Request('GET', 'https://gifs.so/api/health'));

        $transport = new Psr18Transport($psrClient, $factory);

        try {
            $transport->request('GET', 'https://gifs.so/api/health');
            self::fail('Expected GifsApiException.');
        } catch (GifsApiException $e) {
            self::assertSame(0, $e->statusCode);
            self::assertSame('transport_error', $e->errorCode);
            self::assertStringContainsString('Connection timed out', $e->getMessage());
            self::assertSame($psrException, $e->getPrevious());
        }
    }

    public function testTransportResponseNormalizesHeaderCase(): void
    {
        $response = new TransportResponse(429, '{}', ['Retry-After' => ' 30 ', 'X-Test' => 'ok']);

        self::assertSame('30', $response->header('retry-after'));
        self::assertSame('30', $response->header('RETRY-AFTER'));
        self::assertSame('ok', $response->header('x-test'));
        self::assertNull($response->header('missing'));
    }
}
