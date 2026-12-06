<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Dto;

use JsonSerializable;

final readonly class SearchResult implements JsonSerializable
{
    /**
     * @param list<GifItem>     $items
     * @param list<SponsorCard> $sponsors
     */
    public function __construct(
        public array $items,
        public int $total,
        public ?int $nextOffset,
        public string $rankingVersion,
        public array $sponsors = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];
        if (isset($data['items']) && is_array($data['items'])) {
            foreach ($data['items'] as $item) {
                if (is_array($item)) {
                    $items[] = GifItem::fromArray($item);
                }
            }
        }

        $sponsors = [];
        if (isset($data['sponsors']) && is_array($data['sponsors'])) {
            foreach ($data['sponsors'] as $sponsor) {
                if (is_array($sponsor)) {
                    $sponsors[] = SponsorCard::fromArray($sponsor);
                }
            }
        }

        $nextOffset = isset($data['nextOffset']) && is_numeric($data['nextOffset'])
            ? (int) $data['nextOffset']
            : null;

        return new self(
            items: $items,
            total: is_numeric($data['total'] ?? null) ? (int) $data['total'] : count($items),
            nextOffset: $nextOffset,
            rankingVersion: is_string($data['rankingVersion'] ?? null) ? $data['rankingVersion'] : '',
            sponsors: $sponsors,
        );
    }

    public function hasMore(): bool
    {
        return $this->nextOffset !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'items' => array_map(static fn (GifItem $item): array => $item->toArray(), $this->items),
            'sponsors' => array_map(static fn (SponsorCard $sponsor): array => $sponsor->toArray(), $this->sponsors),
            'nextOffset' => $this->nextOffset,
            'rankingVersion' => $this->rankingVersion,
            'total' => $this->total,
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
