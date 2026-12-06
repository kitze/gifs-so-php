<?php

declare(strict_types=1);

return [
    'api_key' => env('GIFS_API_KEY'),
    'base_url' => env('GIFS_BASE_URL', 'https://gifs.so'),
    'timeout' => (float) (env('GIFS_TIMEOUT') ?: 10.0),
];
