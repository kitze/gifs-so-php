<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Exception;

use RuntimeException;
use Throwable;

final class GifsApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly ?string $errorCode = null,
        public readonly ?int $retryAfter = null,
        public readonly ?string $responseBody = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public static function fromResponse(int $statusCode, string $body, ?int $retryAfter = null): self
    {
        $message = sprintf('gifs.so API request failed with HTTP %d', $statusCode);
        $errorCode = match ($statusCode) {
            400 => 'bad_request',
            401 => 'unauthorized',
            403 => 'forbidden',
            404 => 'not_found',
            429 => 'rate_limit_exceeded',
            default => $statusCode >= 500 ? 'server_error' : null,
        };

        $trimmed = trim($body);
        if ($trimmed !== '') {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                if (isset($decoded['message']) && is_string($decoded['message']) && trim($decoded['message']) !== '') {
                    $message = trim($decoded['message']);
                } elseif (isset($decoded['error']) && is_string($decoded['error']) && trim($decoded['error']) !== '') {
                    $message = trim($decoded['error']);
                }

                if (isset($decoded['code']) && is_string($decoded['code']) && trim($decoded['code']) !== '') {
                    $errorCode = trim($decoded['code']);
                } elseif (isset($decoded['errorCode']) && is_string($decoded['errorCode']) && trim($decoded['errorCode']) !== '') {
                    $errorCode = trim($decoded['errorCode']);
                }
            }
        }

        return new self(
            message: $message,
            statusCode: $statusCode,
            errorCode: $errorCode,
            retryAfter: $retryAfter,
            responseBody: $body !== '' ? $body : null,
        );
    }

    public static function transportError(string $message, ?Throwable $previous = null): self
    {
        return new self(
            message: $message,
            statusCode: 0,
            errorCode: 'transport_error',
            retryAfter: null,
            responseBody: null,
            previous: $previous,
        );
    }

    public static function invalidJson(string $body, ?Throwable $previous = null): self
    {
        return new self(
            message: 'Failed to decode JSON response from gifs.so API.',
            statusCode: 0,
            errorCode: 'invalid_json',
            retryAfter: null,
            responseBody: $body !== '' ? $body : null,
            previous: $previous,
        );
    }

    public function isRateLimited(): bool
    {
        return $this->statusCode === 429;
    }

    public function isUnauthorized(): bool
    {
        return $this->statusCode === 401;
    }

    public function isNotFound(): bool
    {
        return $this->statusCode === 404;
    }
}
