<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Dto;

use JsonSerializable;

final readonly class PublicStats implements JsonSerializable
{
    public function __construct(
        public int $totalGifs,
        public int $totalCategories,
        public string $rankingVersion,
        public int $monthlyVisitors,
        public int $monthlyPageviews,
        public int $recentVisitors,
        public ?int $recentPageviews,
        public string $updatedAt,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $recentPageviews = isset($data['recentPageviews']) && is_numeric($data['recentPageviews'])
            ? (int) $data['recentPageviews']
            : null;

        return new self(
            totalGifs: is_numeric($data['totalGifs'] ?? null) ? (int) $data['totalGifs'] : 0,
            totalCategories: is_numeric($data['totalCategories'] ?? null) ? (int) $data['totalCategories'] : 0,
            rankingVersion: is_string($data['rankingVersion'] ?? null) ? $data['rankingVersion'] : '',
            monthlyVisitors: is_numeric($data['monthlyVisitors'] ?? null) ? (int) $data['monthlyVisitors'] : 0,
            monthlyPageviews: is_numeric($data['monthlyPageviews'] ?? null) ? (int) $data['monthlyPageviews'] : 0,
            recentVisitors: is_numeric($data['recentVisitors'] ?? null) ? (int) $data['recentVisitors'] : 0,
            recentPageviews: $recentPageviews,
            updatedAt: is_scalar($data['updatedAt'] ?? null) ? (string) $data['updatedAt'] : '',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'totalGifs' => $this->totalGifs,
            'totalCategories' => $this->totalCategories,
            'rankingVersion' => $this->rankingVersion,
            'monthlyVisitors' => $this->monthlyVisitors,
            'monthlyPageviews' => $this->monthlyPageviews,
            'recentVisitors' => $this->recentVisitors,
            'recentPageviews' => $this->recentPageviews,
            'updatedAt' => $this->updatedAt,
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
