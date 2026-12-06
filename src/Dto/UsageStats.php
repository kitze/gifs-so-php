<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Dto;

use JsonSerializable;

final readonly class UsageStats implements JsonSerializable
{
    /**
     * @param list<DailyUsage>        $daily
     * @param array<int|string, mixed> $buckets
     */
    public function __construct(
        public string $plan,
        public string $planName,
        public int $dayConsumed,
        public int $dayLimit,
        public int $minuteLimit,
        public string $day,
        public array $daily = [],
        public array $buckets = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $daily = [];
        if (isset($data['daily']) && is_array($data['daily'])) {
            foreach ($data['daily'] as $entry) {
                if (is_array($entry)) {
                    $daily[] = DailyUsage::fromArray($entry);
                }
            }
        }

        $buckets = isset($data['buckets']) && is_array($data['buckets'])
            ? $data['buckets']
            : [];

        return new self(
            plan: is_string($data['plan'] ?? null) ? $data['plan'] : '',
            planName: is_string($data['planName'] ?? null) ? $data['planName'] : '',
            dayConsumed: is_numeric($data['dayConsumed'] ?? null) ? (int) $data['dayConsumed'] : 0,
            dayLimit: is_numeric($data['dayLimit'] ?? null) ? (int) $data['dayLimit'] : 0,
            minuteLimit: is_numeric($data['minuteLimit'] ?? null) ? (int) $data['minuteLimit'] : 0,
            day: is_string($data['day'] ?? null) ? $data['day'] : '',
            daily: $daily,
            buckets: $buckets,
        );
    }

    public function remainingToday(): int
    {
        return max(0, $this->dayLimit - $this->dayConsumed);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'plan' => $this->plan,
            'planName' => $this->planName,
            'dayConsumed' => $this->dayConsumed,
            'dayLimit' => $this->dayLimit,
            'minuteLimit' => $this->minuteLimit,
            'day' => $this->day,
            'daily' => array_map(static fn (DailyUsage $entry): array => $entry->toArray(), $this->daily),
            'buckets' => $this->buckets,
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
