<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Dto;

use JsonSerializable;

final readonly class DailyUsage implements JsonSerializable
{
    public function __construct(
        public int $id,
        public int $userId,
        public string $day,
        public string $transport,
        public string $operation,
        public int $requests,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $rawUserId = $data['userId'] ?? $data['user_id'] ?? 0;

        return new self(
            id: is_numeric($data['id'] ?? null) ? (int) $data['id'] : 0,
            userId: is_numeric($rawUserId) ? (int) $rawUserId : 0,
            day: is_string($data['day'] ?? null) ? $data['day'] : '',
            transport: is_string($data['transport'] ?? null) ? $data['transport'] : '',
            operation: is_string($data['operation'] ?? null) ? $data['operation'] : '',
            requests: is_numeric($data['requests'] ?? null) ? (int) $data['requests'] : 0,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'userId' => $this->userId,
            'day' => $this->day,
            'transport' => $this->transport,
            'operation' => $this->operation,
            'requests' => $this->requests,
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
