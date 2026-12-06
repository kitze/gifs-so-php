<?php

declare(strict_types=1);

namespace Kitze\GifsSo;

use InvalidArgumentException;
use JsonException;
use Kitze\GifsSo\Dto\Category;
use Kitze\GifsSo\Dto\GifItem;
use Kitze\GifsSo\Dto\PublicStats;
use Kitze\GifsSo\Dto\SearchResult;
use Kitze\GifsSo\Dto\UsageStats;
use Kitze\GifsSo\Exception\GifsApiException;
use Kitze\GifsSo\Transport\CurlTransport;
use Kitze\GifsSo\Transport\TransportInterface;

final class GifsClient
{
    public const DEFAULT_BASE_URL = 'https://gifs.so';
    public const DEFAULT_TIMEOUT = 10.0;

    private readonly ?string $apiKey;
    private readonly string $baseUrl;
    private readonly float $timeout;
    private readonly TransportInterface $transport;

    public function __construct(
        ?string $apiKey = null,
        string $baseUrl = self::DEFAULT_BASE_URL,
        float $timeout = self::DEFAULT_TIMEOUT,
        ?TransportInterface $transport = null,
    ) {
        $trimmedKey = $apiKey !== null ? trim($apiKey) : null;
        $this->apiKey = $trimmedKey !== '' ? $trimmedKey : null;

        $normalizedBaseUrl = rtrim(trim($baseUrl), '/');
        $scheme = parse_url($normalizedBaseUrl, PHP_URL_SCHEME);
        if (
            $normalizedBaseUrl === ''
            || filter_var($normalizedBaseUrl, FILTER_VALIDATE_URL) === false
            || !is_string($scheme)
            || !in_array(strtolower($scheme), ['http', 'https'], true)
        ) {
            throw new InvalidArgumentException('Base URL must be a valid http or https URL.');
        }

        if ($timeout <= 0.0 || !is_finite($timeout)) {
            throw new InvalidArgumentException('Timeout must be a positive finite number of seconds.');
        }

        $this->baseUrl = $normalizedBaseUrl;
        $this->timeout = $timeout;
        $this->transport = $transport ?? new CurlTransport();
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'apiKey' => $this->apiKey !== null ? '[REDACTED]' : null,
            'baseUrl' => $this->baseUrl,
            'timeout' => $this->timeout,
            'transport' => $this->transport::class,
        ];
    }

    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    public function timeout(): float
    {
        return $this->timeout;
    }

    public function hasApiKey(): bool
    {
        return $this->apiKey !== null;
    }

    public function search(
        ?string $query = null,
        ?string $category = null,
        int $limit = 24,
        int $offset = 0,
    ): SearchResult {
        $params = [
            'limit' => max(1, min(100, $limit)),
            'offset' => max(0, $offset),
        ];

        if ($query !== null && trim($query) !== '') {
            $params['query'] = trim($query);
        }

        if ($category !== null && trim($category) !== '') {
            $params['category'] = trim($category);
        }

        $data = $this->getJson('/api/rest/gifs', $params);

        return SearchResult::fromArray($data);
    }

    public function get(string $id): GifItem
    {
        $trimmedId = trim($id);
        if ($trimmedId === '') {
            throw new InvalidArgumentException('GIF ID must not be empty.');
        }

        $data = $this->getJson('/api/rest/gifs/' . rawurlencode($trimmedId));

        return GifItem::fromArray($data);
    }

    /**
     * @return list<Category>
     */
    public function categories(): array
    {
        $data = $this->getJson('/api/rest/categories');

        $categories = [];
        foreach ($data as $item) {
            if (is_array($item)) {
                $categories[] = Category::fromArray($item);
            }
        }

        return $categories;
    }

    public function usage(): UsageStats
    {
        $data = $this->getJson('/api/rest/usage');

        return UsageStats::fromArray($data);
    }

    public function stats(): PublicStats
    {
        $data = $this->getJson('/api/public/stats');

        return PublicStats::fromArray($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function health(): array
    {
        return $this->getJson('/api/health');
    }

    /**
     * Drop-in Tenor v2 compatible search endpoint (`GET /v2/search`).
     *
     * @return array<string, mixed>
     */
    public function tenorSearch(string $q, int $limit = 24, ?string $pos = null): array
    {
        $params = [
            'q' => trim($q),
            'limit' => max(1, min(50, $limit)),
        ];

        if ($pos !== null && trim($pos) !== '') {
            $params['pos'] = trim($pos);
        }

        return $this->getJson('/v2/search', $params);
    }

    /**
     * Drop-in Tenor v2 compatible featured endpoint (`GET /v2/featured`).
     *
     * @return array<string, mixed>
     */
    public function tenorFeatured(int $limit = 24, ?string $pos = null): array
    {
        $params = [
            'limit' => max(1, min(50, $limit)),
        ];

        if ($pos !== null && trim($pos) !== '') {
            $params['pos'] = trim($pos);
        }

        return $this->getJson('/v2/featured', $params);
    }

    /**
     * Drop-in Tenor v2 compatible categories endpoint (`GET /v2/categories`).
     *
     * @return array<string, mixed>
     */
    public function tenorCategories(?string $locale = null): array
    {
        $params = [];
        if ($locale !== null && trim($locale) !== '') {
            $params['locale'] = trim($locale);
        }

        return $this->getJson('/v2/categories', $params);
    }

    /**
     * Drop-in Tenor v2 compatible autocomplete endpoint (`GET /v2/autocomplete`).
     *
     * @return array<string, mixed>
     */
    public function tenorAutocomplete(string $q, int $limit = 10): array
    {
        return $this->getJson('/v2/autocomplete', [
            'q' => trim($q),
            'limit' => max(1, min(50, $limit)),
        ]);
    }

    /**
     * Drop-in Tenor v2 compatible batch posts endpoint (`GET /v2/posts`).
     *
     * @param list<string> $ids
     *
     * @return array<string, mixed>
     */
    public function tenorPosts(array $ids): array
    {
        $cleaned = [];
        foreach ($ids as $id) {
            $trimmed = trim($id);
            if ($trimmed !== '') {
                $cleaned[] = $trimmed;
            }
        }

        if ($cleaned === []) {
            throw new InvalidArgumentException('At least one non-empty GIF ID is required.');
        }

        return $this->getJson('/v2/posts', [
            'ids' => implode(',', $cleaned),
        ]);
    }

    /**
     * @param array<string, int|string> $query
     *
     * @return array<mixed>
     */
    private function getJson(string $path, array $query = []): array
    {
        $url = $this->baseUrl . $path;
        if ($query !== []) {
            $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        $headers = [
            'Accept' => 'application/json',
        ];

        if ($this->apiKey !== null) {
            $headers['x-api-key'] = $this->apiKey;
        }

        $response = $this->transport->request('GET', $url, $headers, $this->timeout);

        if ($response->statusCode < 200 || $response->statusCode >= 300) {
            $retryAfter = self::parseRetryAfter($response->header('retry-after'));

            throw GifsApiException::fromResponse(
                statusCode: $response->statusCode,
                body: $response->body,
                retryAfter: $retryAfter,
            );
        }

        try {
            $decoded = json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw GifsApiException::invalidJson($response->body, $e);
        }

        if (!is_array($decoded)) {
            throw GifsApiException::invalidJson($response->body);
        }

        return $decoded;
    }

    private static function parseRetryAfter(?string $raw): ?int
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        if (ctype_digit($trimmed)) {
            return (int) $trimmed;
        }

        $timestamp = strtotime($trimmed);
        if ($timestamp === false) {
            return null;
        }

        return max(0, $timestamp - time());
    }
}
