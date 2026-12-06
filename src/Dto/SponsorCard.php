<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Dto;

use JsonSerializable;

final readonly class SponsorCard implements JsonSerializable
{
    /**
     * @param list<string> $targetQueries
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $description,
        public string $url,
        public ?string $clickUrl = null,
        public ?string $imageUrl = null,
        public string $layout = 'bold',
        public string $plan = 'standard',
        public bool $sponsored = true,
        public array $targetQueries = [],
        public bool $intentMatched = false,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $targetQueries = [];
        if (isset($data['targetQueries']) && is_array($data['targetQueries'])) {
            foreach ($data['targetQueries'] as $query) {
                if (is_string($query)) {
                    $targetQueries[] = $query;
                }
            }
        }

        return new self(
            id: is_scalar($data['id'] ?? null) ? (string) $data['id'] : '',
            name: is_string($data['name'] ?? null) ? $data['name'] : '',
            description: is_string($data['description'] ?? null) ? $data['description'] : '',
            url: is_string($data['url'] ?? null) ? $data['url'] : '',
            clickUrl: isset($data['clickUrl']) && is_string($data['clickUrl']) && $data['clickUrl'] !== ''
                ? $data['clickUrl']
                : null,
            imageUrl: isset($data['imageUrl']) && is_string($data['imageUrl']) && $data['imageUrl'] !== ''
                ? $data['imageUrl']
                : null,
            layout: is_string($data['layout'] ?? null) ? $data['layout'] : 'bold',
            plan: is_string($data['plan'] ?? null) ? $data['plan'] : 'standard',
            sponsored: isset($data['sponsored']) ? (bool) $data['sponsored'] : true,
            targetQueries: $targetQueries,
            intentMatched: isset($data['intentMatched']) ? (bool) $data['intentMatched'] : false,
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
            'description' => $this->description,
            'url' => $this->url,
            'clickUrl' => $this->clickUrl,
            'imageUrl' => $this->imageUrl,
            'layout' => $this->layout,
            'plan' => $this->plan,
            'sponsored' => $this->sponsored,
            'targetQueries' => $this->targetQueries,
            'intentMatched' => $this->intentMatched,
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
