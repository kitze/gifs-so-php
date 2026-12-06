<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Transport;

use Kitze\GifsSo\Exception\GifsApiException;

interface TransportInterface
{
    /**
     * @param array<string, string> $headers
     *
     * @throws GifsApiException
     */
    public function request(
        string $method,
        string $url,
        array $headers = [],
        float $timeout = 10.0,
    ): TransportResponse;
}
