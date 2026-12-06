<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Dto;

use JsonSerializable;

final readonly class Category implements JsonSerializable
{
    public function __construct(
        public string $id,
        public string $name,
        public int $count,
        public ?GifItem $cover = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $cover = isset($data['cover']) && is_array($data['cover'])
            ? GifItem::fromArray($data['cover'])
            : null;

        return new self(
            id: is_scalar($data['id'] ?? null) ? (string) $data['id'] : '',
            name: is_string($data['name'] ?? null) ? $data['name'] : '',
            count: is_numeric($data['count'] ?? null) ? (int) $data['count'] : 0,
            cover: $cover,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'count' => $this->count,
            'cover' => $this->cover?->toArray(),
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
