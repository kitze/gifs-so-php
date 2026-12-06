<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Dto;

use JsonSerializable;

final readonly class GifItem implements JsonSerializable
{
    /**
     * @param list<string> $tags
     */
    public function __construct(
        public string $id,
        public string $title,
        public string $description,
        public array $tags,
        public ?string $sourceUrl,
        public int $width,
        public int $height,
        public string $gifUrl,
        public ?string $mp4Url,
        public string $thumbnailUrl,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $tags = [];
        if (isset($data['tags']) && is_array($data['tags'])) {
            foreach ($data['tags'] as $tag) {
                if (is_string($tag)) {
                    $tags[] = $tag;
                }
            }
        }

        $sourceUrl = isset($data['sourceUrl']) && is_string($data['sourceUrl']) && $data['sourceUrl'] !== ''
            ? $data['sourceUrl']
            : null;

        $mp4Url = isset($data['mp4Url']) && is_string($data['mp4Url']) && $data['mp4Url'] !== ''
            ? $data['mp4Url']
            : null;

        return new self(
            id: is_scalar($data['id'] ?? null) ? (string) $data['id'] : '',
            title: is_string($data['title'] ?? null) ? $data['title'] : '',
            description: is_string($data['description'] ?? null) ? $data['description'] : '',
            tags: $tags,
            sourceUrl: $sourceUrl,
            width: is_numeric($data['width'] ?? null) ? (int) $data['width'] : 0,
            height: is_numeric($data['height'] ?? null) ? (int) $data['height'] : 0,
            gifUrl: is_string($data['gifUrl'] ?? null) ? $data['gifUrl'] : '',
            mp4Url: $mp4Url,
            thumbnailUrl: is_string($data['thumbnailUrl'] ?? null) ? $data['thumbnailUrl'] : '',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'tags' => $this->tags,
            'sourceUrl' => $this->sourceUrl,
            'width' => $this->width,
            'height' => $this->height,
            'gifUrl' => $this->gifUrl,
            'mp4Url' => $this->mp4Url,
            'thumbnailUrl' => $this->thumbnailUrl,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
