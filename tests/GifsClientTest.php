<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Tests;

use InvalidArgumentException;
use Kitze\GifsSo\Dto\Category;
use Kitze\GifsSo\Dto\DailyUsage;
use Kitze\GifsSo\Dto\GifItem;
use Kitze\GifsSo\Dto\PublicStats;
use Kitze\GifsSo\Dto\SearchResult;
use Kitze\GifsSo\Dto\SponsorCard;
use Kitze\GifsSo\Dto\UsageStats;
use Kitze\GifsSo\Exception\GifsApiException;
use Kitze\GifsSo\GifsClient;
use Kitze\GifsSo\Tests\Support\FakeTransport;
use Kitze\GifsSo\Transport\TransportResponse;
use PHPUnit\Framework\TestCase;

final class GifsClientTest extends TestCase
{
    private const SAMPLE_GIF = [
        'id' => '16754054616247640902',
        'title' => 'Cat Kitty GIF',
        'description' => 'A gray kitten sits with an intensely grumpy stare.',
        'tags' => ['cat', 'kitten', 'angry'],
        'sourceUrl' => 'https://tenor.com/view/cat-kitty-kitten-angry-mad-gif-16754054616247640902',
        'width' => 281,
        'height' => 498,
        'gifUrl' => 'https://media.gifs.so/assets/031079e127788392e8efd1c00256ccc1e715e96b3b38d6d538054a330d0533df.gif',
        'mp4Url' => 'https://media.gifs.so/assets/4b184fa9bf297f5c0bd2e2b906c5a7b15a8d50970631ca8cda4ef31cd6a7246a.mp4',
        'thumbnailUrl' => 'https://media.gifs.so/assets/21010a9eba9605a7b9e971e655f44694d662bcd8ae9030c9d0a2afa13a86db48.png',
    ];

    public function testSearchSendsQueryParamsAndHydratesSearchResult(): void
    {
        $transport = new FakeTransport();
        $transport->queueJson([
            'items' => [self::SAMPLE_GIF],
            'sponsors' => [
                [
                    'id' => 'sp_1',
                    'name' => 'Example Sponsor',
                    'description' => 'Fast developer tools.',
                    'url' => 'https://example.com/',
                    'clickUrl' => 'https://gifs.so/api/sponsors/1/click',
                    'imageUrl' => 'https://media.gifs.so/sponsors/example.png',
                    'layout' => 'bold',
                    'plan' => 'standard',
                    'sponsored' => true,
                    'targetQueries' => ['cat'],
                    'intentMatched' => true,
                ],
            ],
            'nextOffset' => 10,
            'rankingVersion' => 'catalog',
            'total' => 250,
        ]);

        $client = new GifsClient(
            apiKey: 'gifs_test_secret_123',
            baseUrl: 'https://gifs.so/',
            timeout: 7.5,
            transport: $transport,
        );

        $result = $client->search(query: 'happy cat', category: 'animals', limit: 10, offset: 5);

        self::assertInstanceOf(SearchResult::class, $result);
        self::assertSame(250, $result->total);
        self::assertSame(10, $result->nextOffset);
        self::assertTrue($result->hasMore());
        self::assertSame('catalog', $result->rankingVersion);
        self::assertCount(1, $result->items);
        self::assertInstanceOf(GifItem::class, $result->items[0]);
        self::assertSame('16754054616247640902', $result->items[0]->id);
        self::assertSame(['cat', 'kitten', 'angry'], $result->items[0]->tags);
        self::assertSame(281, $result->items[0]->width);
        self::assertSame(498, $result->items[0]->height);

        self::assertCount(1, $result->sponsors);
        self::assertInstanceOf(SponsorCard::class, $result->sponsors[0]);
        self::assertSame('Example Sponsor', $result->sponsors[0]->name);
        self::assertSame('https://gifs.so/api/sponsors/1/click', $result->sponsors[0]->clickUrl);
        self::assertTrue($result->sponsors[0]->intentMatched);

        $request = $transport->lastRequest();
        self::assertSame('GET', $request['method']);
        self::assertSame(
            'https://gifs.so/api/rest/gifs?limit=10&offset=5&query=happy%20cat&category=animals',
            $request['url'],
        );
        self::assertSame('gifs_test_secret_123', $request['headers']['x-api-key']);
        self::assertSame('application/json', $request['headers']['Accept']);
        self::assertSame(7.5, $request['timeout']);

        // Verify JSON serialization roundtrip
        $encoded = json_encode($result, JSON_THROW_ON_ERROR);
        $decoded = json_decode($encoded, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('16754054616247640902', $decoded['items'][0]['id']);
        self::assertSame('sp_1', $decoded['sponsors'][0]['id']);
    }

    public function testSearchClampsLimitAndOffsetAndOmitsApiKeyWhenAnonymous(): void
    {
        $transport = new FakeTransport();
        $transport->queueJson([
            'items' => [],
            'sponsors' => [],
            'nextOffset' => null,
            'rankingVersion' => 'catalog',
            'total' => 0,
        ]);

        $client = new GifsClient(transport: $transport);
        $result = $client->search(limit: 500, offset: -10);

        self::assertFalse($client->hasApiKey());
        self::assertFalse($result->hasMore());
        self::assertNull($result->nextOffset);

        $request = $transport->lastRequest();
        self::assertSame('https://gifs.so/api/rest/gifs?limit=100&offset=0', $request['url']);
        self::assertArrayNotHasKey('x-api-key', $request['headers']);
    }

    public function testGetFetchesSingleGifAndEncodesId(): void
    {
        $transport = new FakeTransport();
        $transport->queueJson(self::SAMPLE_GIF);

        $client = new GifsClient(apiKey: 'gifs_key', transport: $transport);
        $gif = $client->get('gif/with space');

        self::assertSame('16754054616247640902', $gif->id);
        self::assertSame('Cat Kitty GIF', $gif->title);
        self::assertSame(
            'https://gifs.so/api/rest/gifs/gif%2Fwith%20space',
            $transport->lastRequest()['url'],
        );
    }

    public function testGetRejectsEmptyId(): void
    {
        $client = new GifsClient(transport: new FakeTransport());

        $this->expectException(InvalidArgumentException::class);
        $client->get('   ');
    }

    public function testCategoriesReturnsTypedList(): void
    {
        $transport = new FakeTransport();
        $transport->queueJson([
            [
                'id' => 'angry',
                'name' => 'angry',
                'count' => 1434,
                'cover' => self::SAMPLE_GIF,
            ],
            [
                'id' => 'party',
                'name' => 'party',
                'count' => 980,
                'cover' => null,
            ],
        ]);

        $client = new GifsClient(transport: $transport);
        $categories = $client->categories();

        self::assertCount(2, $categories);
        self::assertContainsOnlyInstancesOf(Category::class, $categories);
        self::assertSame('angry', $categories[0]->id);
        self::assertSame(1434, $categories[0]->count);
        self::assertInstanceOf(GifItem::class, $categories[0]->cover);
        self::assertSame('16754054616247640902', $categories[0]->cover->id);
        self::assertNull($categories[1]->cover);
        self::assertSame('https://gifs.so/api/rest/categories', $transport->lastRequest()['url']);
    }

    public function testUsageHydratesUsageStatsAndDailyEntries(): void
    {
        $transport = new FakeTransport();
        $transport->queueJson([
            'plan' => 'pro',
            'planName' => 'Pro',
            'dayConsumed' => 125,
            'dayLimit' => 10000,
            'minuteLimit' => 300,
            'day' => '2026-12-06',
            'daily' => [
                [
                    'id' => 1,
                    'user_id' => 42,
                    'day' => '2026-12-06',
                    'transport' => 'rest',
                    'operation' => 'gifs.search',
                    'requests' => 125,
                ],
            ],
            'buckets' => [
                ['keyId' => 'k_1', 'requests' => 125],
            ],
        ]);

        $client = new GifsClient(apiKey: 'gifs_pro_key', transport: $transport);
        $usage = $client->usage();

        self::assertInstanceOf(UsageStats::class, $usage);
        self::assertSame('pro', $usage->plan);
        self::assertSame('Pro', $usage->planName);
        self::assertSame(125, $usage->dayConsumed);
        self::assertSame(10000, $usage->dayLimit);
        self::assertSame(9875, $usage->remainingToday());
        self::assertSame(300, $usage->minuteLimit);
        self::assertSame('2026-12-06', $usage->day);
        self::assertCount(1, $usage->daily);
        self::assertInstanceOf(DailyUsage::class, $usage->daily[0]);
        self::assertSame(42, $usage->daily[0]->userId);
        self::assertSame('gifs.search', $usage->daily[0]->operation);
        self::assertCount(1, $usage->buckets);
        self::assertSame('https://gifs.so/api/rest/usage', $transport->lastRequest()['url']);
    }

    public function testStatsHydratesPublicStatsIncludingNullableRecentPageviews(): void
    {
        $transport = new FakeTransport();
        $transport->queueJson([
            'totalGifs' => 1962033,
            'totalCategories' => 56,
            'rankingVersion' => 'catalog',
            'monthlyVisitors' => 13605,
            'monthlyPageviews' => 14471,
            'recentVisitors' => 3,
            'recentPageviews' => null,
            'updatedAt' => '2026-12-04T22:05:00Z',
        ]);

        $client = new GifsClient(transport: $transport);
        $stats = $client->stats();

        self::assertInstanceOf(PublicStats::class, $stats);
        self::assertSame(1962033, $stats->totalGifs);
        self::assertSame(56, $stats->totalCategories);
        self::assertSame('catalog', $stats->rankingVersion);
        self::assertSame(13605, $stats->monthlyVisitors);
        self::assertSame(14471, $stats->monthlyPageviews);
        self::assertSame(3, $stats->recentVisitors);
        self::assertNull($stats->recentPageviews);
        self::assertSame('2026-12-04T22:05:00Z', $stats->updatedAt);
        self::assertSame('https://gifs.so/api/public/stats', $transport->lastRequest()['url']);
    }

    public function testHealthReturnsDecodedArray(): void
    {
        $transport = new FakeTransport();
        $transport->queueJson(['ok' => true, 'service' => 'gifs.so-laravel-rust']);

        $client = new GifsClient(transport: $transport);
        $health = $client->health();

        self::assertSame(['ok' => true, 'service' => 'gifs.so-laravel-rust'], $health);
        self::assertSame('https://gifs.so/api/health', $transport->lastRequest()['url']);
    }

    public function testTenorCompatEndpoints(): void
    {
        $transport = new FakeTransport();
        $transport->queueJson(['results' => [['id' => '1']], 'next' => '24']);
        $transport->queueJson(['results' => [['id' => '2']], 'next' => '10']);
        $transport->queueJson(['locale' => 'en_US', 'tags' => []]);
        $transport->queueJson(['results' => ['cat', 'cats']]);
        $transport->queueJson(['results' => [['id' => '1'], ['id' => '2']]]);

        $client = new GifsClient(apiKey: 'gifs_secret', transport: $transport);

        $search = $client->tenorSearch('cat', 24, '12');
        self::assertSame('24', $search['next']);
        self::assertSame('https://gifs.so/v2/search?q=cat&limit=24&pos=12', $transport->lastRequest()['url']);
        self::assertSame('gifs_secret', $transport->lastRequest()['headers']['x-api-key']);

        $featured = $client->tenorFeatured(10, '5');
        self::assertSame('10', $featured['next']);
        self::assertSame('https://gifs.so/v2/featured?limit=10&pos=5', $transport->lastRequest()['url']);

        $cats = $client->tenorCategories('en_US');
        self::assertSame('en_US', $cats['locale']);
        self::assertSame('https://gifs.so/v2/categories?locale=en_US', $transport->lastRequest()['url']);

        $auto = $client->tenorAutocomplete('ca', 5);
        self::assertSame(['cat', 'cats'], $auto['results']);
        self::assertSame('https://gifs.so/v2/autocomplete?q=ca&limit=5', $transport->lastRequest()['url']);

        $posts = $client->tenorPosts(['1', '2']);
        self::assertCount(2, $posts['results']);
        self::assertSame('https://gifs.so/v2/posts?ids=1%2C2', $transport->lastRequest()['url']);
    }

    public function testTenorPostsRejectsEmptyIds(): void
    {
        $client = new GifsClient(transport: new FakeTransport());

        $this->expectException(InvalidArgumentException::class);
        $client->tenorPosts(['', '  ']);
    }

    public function testRateLimitErrorExposesStatusCodeErrorCodeRetryAfterAndBody(): void
    {
        $transport = new FakeTransport();
        $body = json_encode([
            'error' => 'Rate limit exceeded',
            'upgradeUrl' => 'https://gifs.so/pricing',
        ], JSON_THROW_ON_ERROR);
        $transport->queueResponse(new TransportResponse(
            statusCode: 429,
            body: $body,
            headers: ['Retry-After' => '42'],
        ));

        $client = new GifsClient(transport: $transport);

        try {
            $client->search('cat');
            self::fail('Expected GifsApiException for HTTP 429.');
        } catch (GifsApiException $e) {
            self::assertSame(429, $e->statusCode);
            self::assertSame('rate_limit_exceeded', $e->errorCode);
            self::assertSame(42, $e->retryAfter);
            self::assertSame('Rate limit exceeded', $e->getMessage());
            self::assertSame($body, $e->responseBody);
            self::assertTrue($e->isRateLimited());
            self::assertFalse($e->isUnauthorized());
            self::assertFalse($e->isNotFound());
        }
    }

    public function testRetryAfterParsesHttpDateHeader(): void
    {
        $transport = new FakeTransport();
        $futureDate = gmdate('D, d M Y H:i:s', time() + 120) . ' GMT';
        $transport->queueResponse(new TransportResponse(
            statusCode: 429,
            body: '{"error":"Slow down"}',
            headers: ['retry-after' => $futureDate],
        ));

        $client = new GifsClient(transport: $transport);

        try {
            $client->search('dog');
            self::fail('Expected GifsApiException.');
        } catch (GifsApiException $e) {
            self::assertNotNull($e->retryAfter);
            self::assertGreaterThanOrEqual(115, $e->retryAfter);
            self::assertLessThanOrEqual(125, $e->retryAfter);
        }
    }

    public function testUnauthorizedAndNotFoundAndCustomErrorCodes(): void
    {
        $transport = new FakeTransport();
        $transport->queueResponse(new TransportResponse(401, '{"error":"Valid API key required"}'));
        $transport->queueResponse(new TransportResponse(404, '{"message":"GIF not found","code":"gif_missing"}'));

        $client = new GifsClient(transport: $transport);

        try {
            $client->usage();
            self::fail('Expected 401 exception.');
        } catch (GifsApiException $e) {
            self::assertSame(401, $e->statusCode);
            self::assertSame('unauthorized', $e->errorCode);
            self::assertSame('Valid API key required', $e->getMessage());
            self::assertTrue($e->isUnauthorized());
        }

        try {
            $client->get('missing');
            self::fail('Expected 404 exception.');
        } catch (GifsApiException $e) {
            self::assertSame(404, $e->statusCode);
            self::assertSame('gif_missing', $e->errorCode);
            self::assertSame('GIF not found', $e->getMessage());
            self::assertTrue($e->isNotFound());
        }
    }

    public function testInvalidJsonThrowsTypedGifsApiException(): void
    {
        $transport = new FakeTransport();
        $transport->queueResponse(new TransportResponse(200, '<html>not json</html>'));

        $client = new GifsClient(transport: $transport);

        try {
            $client->health();
            self::fail('Expected GifsApiException on malformed JSON.');
        } catch (GifsApiException $e) {
            self::assertSame(0, $e->statusCode);
            self::assertSame('invalid_json', $e->errorCode);
            self::assertSame('<html>not json</html>', $e->responseBody);
        }
    }

    public function testDebugInfoRedactsApiKey(): void
    {
        $secret = 'gifs_super_secret_live_token_999';
        $authed = new GifsClient(apiKey: $secret, transport: new FakeTransport());
        $anon = new GifsClient(transport: new FakeTransport());

        $authedDebug = $authed->__debugInfo();
        self::assertSame('[REDACTED]', $authedDebug['apiKey']);
        self::assertSame('https://gifs.so', $authedDebug['baseUrl']);

        $dumped = print_r($authed, true);
        self::assertStringNotContainsString($secret, $dumped);
        self::assertStringContainsString('[REDACTED]', $dumped);

        self::assertNull($anon->__debugInfo()['apiKey']);
    }

    public function testConstructorValidationRejectsInvalidBaseUrlOrTimeout(): void
    {
        try {
            new GifsClient(baseUrl: 'ftp://gifs.so');
            self::fail('Expected InvalidArgumentException for ftp scheme.');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString('http or https', $e->getMessage());
        }

        try {
            new GifsClient(timeout: 0.0);
            self::fail('Expected InvalidArgumentException for zero timeout.');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString('positive finite', $e->getMessage());
        }
    }
}
