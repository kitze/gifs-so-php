<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Tests;

use Kitze\GifsSo\GifsUrls;
use PHPUnit\Framework\TestCase;

final class GifsUrlsTest extends TestCase
{
    private const HASH = '031079e127788392e8efd1c00256ccc1e715e96b3b38d6d538054a330d0533df';

    public function testIsGifUrlValidatesStrictGifAssets(): void
    {
        $gif = 'https://media.gifs.so/assets/' . self::HASH . '.gif';
        $png = 'https://media.gifs.so/assets/' . self::HASH . '.png';
        $mp4 = 'https://media.gifs.so/assets/' . self::HASH . '.mp4';

        self::assertTrue(GifsUrls::isGifUrl($gif));
        self::assertFalse(GifsUrls::isGifUrl($png));
        self::assertFalse(GifsUrls::isGifUrl($mp4));
    }

    public function testIsPreviewUrlValidatesPngWebpAndJpg(): void
    {
        self::assertTrue(GifsUrls::isPreviewUrl('https://media.gifs.so/assets/' . self::HASH . '.png'));
        self::assertTrue(GifsUrls::isPreviewUrl('https://media.gifs.so/assets/' . self::HASH . '.webp'));
        self::assertTrue(GifsUrls::isPreviewUrl('https://media.gifs.so/assets/' . self::HASH . '.jpg'));

        self::assertFalse(GifsUrls::isPreviewUrl('https://media.gifs.so/assets/' . self::HASH . '.gif'));
        self::assertFalse(GifsUrls::isPreviewUrl('https://media.gifs.so/assets/' . self::HASH . '.mp4'));
        self::assertFalse(GifsUrls::isPreviewUrl('https://media.gifs.so/assets/' . self::HASH . '.jpeg'));
    }

    public function testIsVideoUrlValidatesMp4(): void
    {
        self::assertTrue(GifsUrls::isVideoUrl('https://media.gifs.so/assets/' . self::HASH . '.mp4'));
        self::assertFalse(GifsUrls::isVideoUrl('https://media.gifs.so/assets/' . self::HASH . '.gif'));
        self::assertFalse(GifsUrls::isVideoUrl('https://media.gifs.so/assets/' . self::HASH . '.webm'));
    }

    public function testIsMediaUrlAcceptsAllAllowedAssetExtensions(): void
    {
        foreach (['gif', 'png', 'webp', 'jpg', 'mp4'] as $ext) {
            self::assertTrue(GifsUrls::isMediaUrl('https://media.gifs.so/assets/' . self::HASH . '.' . $ext));
        }

        self::assertFalse(GifsUrls::isMediaUrl('https://media.gifs.so/assets/' . self::HASH . '.svg'));
    }

    public function testRejectsUnsafeAndMalformedUrls(): void
    {
        $invalid = [
            '',
            'http://media.gifs.so/assets/' . self::HASH . '.gif',
            'https://media.gifs.so.evil.com/assets/' . self::HASH . '.gif',
            'https://evil.com/assets/' . self::HASH . '.gif',
            'https://media.gifs.so/assets/' . strtoupper(self::HASH) . '.gif',
            'https://media.gifs.so/assets/' . substr(self::HASH, 0, 63) . '.gif',
            'https://media.gifs.so/assets/' . self::HASH . 'a.gif',
            'https://media.gifs.so/assets/' . self::HASH . '.gif?foo=bar',
            'https://media.gifs.so/assets/' . self::HASH . '.gif#hash',
            'https://media.gifs.so/assets/' . self::HASH . ".gif\n",
            'https://media.gifs.so/assets/../' . self::HASH . '.gif',
            'https://media.gifs.so/sponsors/example.png',
        ];

        foreach ($invalid as $url) {
            self::assertFalse(GifsUrls::isGifUrl($url), "Expected isGifUrl to reject: {$url}");
            self::assertFalse(GifsUrls::isPreviewUrl($url), "Expected isPreviewUrl to reject: {$url}");
            self::assertFalse(GifsUrls::isVideoUrl($url), "Expected isVideoUrl to reject: {$url}");
            self::assertFalse(GifsUrls::isMediaUrl($url), "Expected isMediaUrl to reject: {$url}");
        }
    }
}
