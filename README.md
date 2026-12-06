# kitze/gifs-so

Official PHP 8.2+ and Laravel SDK for the [gifs.so](https://gifs.so) reaction GIF REST API and Tenor v2 compatibility endpoints.

- Zero heavy runtime dependencies (uses built-in `ext-curl` and `ext-json`, with an optional PSR-18 adapter)
- Strict `readonly` DTOs (`SearchResult`, `GifItem`, `SponsorCard`, `Category`, `UsageStats`, `PublicStats`) implementing `JsonSerializable`
- Auto-discovered Laravel service provider, publishable `config/gifs.php`, and `Gifs` facade (without requiring `illuminate/support` in plain PHP apps)
- Strict `media.gifs.so` URL validators (`GifsUrls::isGifUrl`, `isPreviewUrl`, `isVideoUrl`, `isMediaUrl`)
- Typed `GifsApiException` with HTTP status, error code, `Retry-After` seconds, and raw response body
- Automatic API key redaction in `GifsClient::__debugInfo()`

## Installation

```bash
composer require kitze/gifs-so
```

Requires PHP 8.2 or newer with `ext-curl` and `ext-json`.

## Plain PHP Quick Start

```php
<?php

declare(strict_types=1);

use Kitze\GifsSo\GifsClient;

// API key is optional for public endpoints.
// Create a free or Pro API key at https://gifs.so/settings for higher limits,
// usage tracking, and ad-free responses.
$client = new GifsClient(
    apiKey: getenv('GIFS_API_KEY') ?: null,
);

$results = $client->search(query: 'excited cat', limit: 12);

foreach ($results->items as $gif) {
    echo "{$gif->title}: {$gif->gifUrl}\n";
}

$gif = $client->get('16754054616247640902');
$categories = $client->categories();
$stats = $client->stats();
```

## Laravel Integration

Package discovery registers `Kitze\GifsSo\Laravel\GifsServiceProvider` and the `Gifs` facade alias automatically.

Publish the configuration file if you want to customize it:

```bash
php artisan vendor:publish --tag=gifs-config
```

Add your API key to `.env`:

```dotenv
GIFS_API_KEY=gifs_your_api_key
GIFS_BASE_URL=https://gifs.so
GIFS_TIMEOUT=10
```

### Using the Facade

```php
use Kitze\GifsSo\Laravel\Facades\Gifs;

$results = Gifs::search('celebration', limit: 12);
$gif = Gifs::get('16754054616247640902');
$categories = Gifs::categories();
```

### Using Dependency Injection

```php
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Kitze\GifsSo\GifsClient;

final class GifSearchController
{
    public function __invoke(Request $request, GifsClient $gifs): JsonResponse
    {
        $result = $gifs->search(
            query: $request->string('q')->toString() ?: null,
            category: $request->string('category')->toString() ?: null,
            limit: $request->integer('limit', 24),
            offset: $request->integer('offset', 0),
        );

        return response()->json($result);
    }
}
```

## Custom HTTP Transport (PSR-18 / Guzzle / Symfony HttpClient)

By default `GifsClient` uses `CurlTransport` (zero external dependencies). To plug in any PSR-18 client (such as Guzzle or Symfony HttpClient), pass `Psr18Transport`:

```php
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Kitze\GifsSo\GifsClient;
use Kitze\GifsSo\Transport\Psr18Transport;

$transport = new Psr18Transport(
    client: new Client(['timeout' => 10.0]),
    requestFactory: new HttpFactory(),
);

$gifs = new GifsClient(
    apiKey: getenv('GIFS_API_KEY') ?: null,
    transport: $transport,
);
```

In Laravel, binding `Kitze\GifsSo\Transport\TransportInterface` in the container automatically injects your custom transport into the `GifsClient` singleton.

## Tenor v2 Drop-In Compatibility

```php
$tenor = $client->tenorSearch(q: 'thumbs up', limit: 20, pos: null);
$featured = $client->tenorFeatured(limit: 20);
$tags = $client->tenorCategories('en_US');
$suggestions = $client->tenorAutocomplete('hap', limit: 8);
$posts = $client->tenorPosts(['16754054616247640902']);
```

## Media URL Validation

Validate user-supplied or stored `media.gifs.so` asset URLs before rendering:

```php
use Kitze\GifsSo\GifsUrls;

GifsUrls::isGifUrl($gif->gifUrl);            // https://media.gifs.so/assets/<64-hex>.gif
GifsUrls::isPreviewUrl($gif->thumbnailUrl);  // https://media.gifs.so/assets/<64-hex>.(png|webp|jpg)
GifsUrls::isVideoUrl($gif->mp4Url ?? '');    // https://media.gifs.so/assets/<64-hex>.mp4
GifsUrls::isMediaUrl($url);                  // Any of the above extensions
```

## Error Handling

All API HTTP errors, network failures, and malformed JSON responses throw `Kitze\GifsSo\Exception\GifsApiException`:

```php
use Kitze\GifsSo\Exception\GifsApiException;

try {
    $usage = $client->usage();
} catch (GifsApiException $e) {
    if ($e->isRateLimited()) {
        // Retry after $e->retryAfter seconds
    } elseif ($e->isUnauthorized()) {
        // Missing or invalid x-api-key
    } elseif ($e->isNotFound()) {
        // GIF ID not found
    }

    error_log(sprintf(
        'gifs.so error (%d / %s): %s',
        $e->statusCode,
        $e->errorCode ?? 'unknown',
        $e->getMessage(),
    ));
}
```

## API Reference

| Method | Endpoint | Return Type |
| --- | --- | --- |
| `search(?string $query = null, ?string $category = null, int $limit = 24, int $offset = 0)` | `GET /api/rest/gifs` | `SearchResult` |
| `get(string $id)` | `GET /api/rest/gifs/{id}` | `GifItem` |
| `categories()` | `GET /api/rest/categories` | `list<Category>` |
| `usage()` | `GET /api/rest/usage` | `UsageStats` |
| `stats()` | `GET /api/public/stats` | `PublicStats` |
| `health()` | `GET /api/health` | `array<string, mixed>` |
| `tenorSearch(string $q, int $limit = 24, ?string $pos = null)` | `GET /v2/search` | `array<string, mixed>` |
| `tenorFeatured(int $limit = 24, ?string $pos = null)` | `GET /v2/featured` | `array<string, mixed>` |
| `tenorCategories(?string $locale = null)` | `GET /v2/categories` | `array<string, mixed>` |
| `tenorAutocomplete(string $q, int $limit = 10)` | `GET /v2/autocomplete` | `array<string, mixed>` |
| `tenorPosts(array $ids)` | `GET /v2/posts` | `array<string, mixed>` |

## Documentation & Links

- Website: https://gifs.so
- API & SDK Docs: https://gifs.so/docs
- Interactive OpenAPI Reference: https://gifs.so/api/docs
- AI Agent & MCP Docs: https://gifs.so/docs/agents

## Development

```bash
composer install
composer test
```

## License

MIT. See [LICENSE](LICENSE).
