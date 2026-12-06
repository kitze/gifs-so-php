<?php

declare(strict_types=1);

namespace Kitze\GifsSo;

final class GifsUrls
{
    private const GIF_PATTERN = '#\Ahttps://media\.gifs\.so/assets/[a-f0-9]{64}\.gif\z#';
    private const PREVIEW_PATTERN = '#\Ahttps://media\.gifs\.so/assets/[a-f0-9]{64}\.(?:png|webp|jpg)\z#';
    private const VIDEO_PATTERN = '#\Ahttps://media\.gifs\.so/assets/[a-f0-9]{64}\.mp4\z#';
    private const MEDIA_PATTERN = '#\Ahttps://media\.gifs\.so/assets/[a-f0-9]{64}\.(?:gif|png|webp|jpg|mp4)\z#';

    private function __construct()
    {
    }

    public static function isGifUrl(string $url): bool
    {
        return preg_match(self::GIF_PATTERN, $url) === 1;
    }

    public static function isPreviewUrl(string $url): bool
    {
        return preg_match(self::PREVIEW_PATTERN, $url) === 1;
    }

    public static function isVideoUrl(string $url): bool
    {
        return preg_match(self::VIDEO_PATTERN, $url) === 1;
    }

    public static function isMediaUrl(string $url): bool
    {
        return preg_match(self::MEDIA_PATTERN, $url) === 1;
    }
}
