<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use Kitze\GifsSo\Dto\Category;
use Kitze\GifsSo\Dto\GifItem;
use Kitze\GifsSo\Dto\PublicStats;
use Kitze\GifsSo\Dto\SearchResult;
use Kitze\GifsSo\Dto\UsageStats;
use Kitze\GifsSo\GifsClient;

/**
 * @method static SearchResult         search(?string $query = null, ?string $category = null, int $limit = 24, int $offset = 0)
 * @method static GifItem              get(string $id)
 * @method static list<Category>       categories()
 * @method static UsageStats           usage()
 * @method static PublicStats          stats()
 * @method static array<string, mixed> health()
 * @method static array<string, mixed> tenorSearch(string $q, int $limit = 24, ?string $pos = null)
 * @method static array<string, mixed> tenorFeatured(int $limit = 24, ?string $pos = null)
 * @method static array<string, mixed> tenorCategories(?string $locale = null)
 * @method static array<string, mixed> tenorAutocomplete(string $q, int $limit = 10)
 * @method static array<string, mixed> tenorPosts(list<string> $ids)
 *
 * @see GifsClient
 */
class Gifs extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return GifsClient::class;
    }
}
