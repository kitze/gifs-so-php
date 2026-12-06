<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Transport;

use Kitze\GifsSo\Exception\GifsApiException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;

final class Psr18Transport implements TransportInterface
{
    public function __construct(
        private readonly ClientInterface $client,
        private readonly RequestFactoryInterface $requestFactory,
    ) {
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
        $request = $this->requestFactory->createRequest(strtoupper($method), $url);

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        if (!$request->hasHeader('Accept')) {
            $request = $request->withHeader('Accept', 'application/json');
        }

        if (!$request->hasHeader('User-Agent')) {
            $request = $request->withHeader('User-Agent', CurlTransport::DEFAULT_USER_AGENT);
        }

        try {
            $response = $this->client->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            throw GifsApiException::transportError(
                sprintf('PSR-18 HTTP client error: %s', $e->getMessage()),
                $e,
            );
        }

        $responseHeaders = [];
        foreach (array_keys($response->getHeaders()) as $name) {
            $responseHeaders[strtolower((string) $name)] = $response->getHeaderLine((string) $name);
        }

        return new TransportResponse(
            statusCode: $response->getStatusCode(),
            body: (string) $response->getBody(),
            headers: $responseHeaders,
        );
    }
}
