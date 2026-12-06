<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Tests\Support;

use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;
use RuntimeException;

/**
 * Minimal PSR-7 request stub for unit-testing Psr18Transport without heavy HTTP packages.
 */
final class InMemoryPsr7Request implements RequestInterface
{
    /** @var array<string, list<string>> */
    private array $headers = [];

    public function __construct(
        private string $method,
        private string $uri,
    ) {
    }

    public function getProtocolVersion(): string
    {
        return '1.1';
    }

    public function withProtocolVersion(string $version): RequestInterface
    {
        return clone $this;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function hasHeader(string $name): bool
    {
        return isset($this->headers[strtolower($name)]);
    }

    public function getHeader(string $name): array
    {
        return $this->headers[strtolower($name)] ?? [];
    }

    public function getHeaderLine(string $name): string
    {
        return implode(', ', $this->getHeader($name));
    }

    public function withHeader(string $name, $value): RequestInterface
    {
        $clone = clone $this;
        $clone->headers[strtolower($name)] = is_array($value) ? array_values($value) : [(string) $value];

        return $clone;
    }

    public function withAddedHeader(string $name, $value): RequestInterface
    {
        $clone = clone $this;
        $key = strtolower($name);
        $values = is_array($value) ? array_values($value) : [(string) $value];
        $clone->headers[$key] = [...($clone->headers[$key] ?? []), ...$values];

        return $clone;
    }

    public function withoutHeader(string $name): RequestInterface
    {
        $clone = clone $this;
        unset($clone->headers[strtolower($name)]);

        return $clone;
    }

    public function getBody(): StreamInterface
    {
        throw new RuntimeException('Not implemented in stub.');
    }

    public function withBody(StreamInterface $body): RequestInterface
    {
        return clone $this;
    }

    public function getRequestTarget(): string
    {
        return $this->uri;
    }

    public function withRequestTarget(string $requestTarget): RequestInterface
    {
        $clone = clone $this;
        $clone->uri = $requestTarget;

        return $clone;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function withMethod(string $method): RequestInterface
    {
        $clone = clone $this;
        $clone->method = $method;

        return $clone;
    }

    public function getUri(): UriInterface
    {
        throw new RuntimeException('Not implemented in stub.');
    }

    public function withUri(UriInterface $uri, bool $preserveHost = false): RequestInterface
    {
        return clone $this;
    }
}
