<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Transport;

use Kitze\GifsSo\Exception\GifsApiException;

final class CurlTransport implements TransportInterface
{
    public const DEFAULT_USER_AGENT = 'gifs-so-php/0.1.0';

    public function __construct(
        private readonly string $userAgent = self::DEFAULT_USER_AGENT,
        private readonly bool $verifySsl = true,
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
        $handle = curl_init($url);
        if ($handle === false) {
            throw GifsApiException::transportError('Failed to initialize cURL handle.');
        }

        $upperMethod = strtoupper($method);
        $formattedHeaders = $this->formatHeaders($headers);
        $timeoutMs = max(1, (int) round($timeout * 1000.0));
        $connectTimeoutMs = min($timeoutMs, 5000);

        /** @var array<string, string> $responseHeaders */
        $responseHeaders = [];

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
            CURLOPT_TIMEOUT_MS => $timeoutMs,
            CURLOPT_CONNECTTIMEOUT_MS => $connectTimeoutMs,
            CURLOPT_HTTPHEADER => $formattedHeaders,
            CURLOPT_HEADERFUNCTION => static function (mixed $ch, string $headerLine) use (&$responseHeaders): int {
                $length = strlen($headerLine);
                $trimmed = trim($headerLine);

                if ($trimmed === '') {
                    return $length;
                }

                if (str_starts_with(strtoupper($trimmed), 'HTTP/')) {
                    $responseHeaders = [];

                    return $length;
                }

                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $name = strtolower(trim($parts[0]));
                    $value = trim($parts[1]);
                    if ($name !== '') {
                        $responseHeaders[$name] = isset($responseHeaders[$name])
                            ? $responseHeaders[$name] . ', ' . $value
                            : $value;
                    }
                }

                return $length;
            },
        ];

        if ($upperMethod === 'GET') {
            $options[CURLOPT_HTTPGET] = true;
        } else {
            $options[CURLOPT_CUSTOMREQUEST] = $upperMethod;
        }

        curl_setopt_array($handle, $options);

        $body = curl_exec($handle);
        if ($body === false) {
            $error = curl_error($handle);
            $errno = curl_errno($handle);

            throw GifsApiException::transportError(
                sprintf('cURL request failed (%d): %s', $errno, $error !== '' ? $error : 'Unknown error'),
            );
        }

        $statusCode = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);

        return new TransportResponse(
            statusCode: $statusCode,
            body: is_string($body) ? $body : '',
            headers: $responseHeaders,
        );
    }

    /**
     * @param array<string, string> $headers
     *
     * @return list<string>
     */
    private function formatHeaders(array $headers): array
    {
        $hasAccept = false;
        $hasUserAgent = false;
        $lines = [];

        foreach ($headers as $name => $value) {
            $lower = strtolower($name);
            if ($lower === 'accept') {
                $hasAccept = true;
            } elseif ($lower === 'user-agent') {
                $hasUserAgent = true;
            }
            $lines[] = sprintf('%s: %s', $name, $value);
        }

        if (!$hasAccept) {
            $lines[] = 'Accept: application/json';
        }

        if (!$hasUserAgent && $this->userAgent !== '') {
            $lines[] = 'User-Agent: ' . $this->userAgent;
        }

        return $lines;
    }
}
