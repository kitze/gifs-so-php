<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Laravel;

use Illuminate\Support\ServiceProvider;
use Kitze\GifsSo\GifsClient;
use Kitze\GifsSo\Transport\TransportInterface;

class GifsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/gifs.php', 'gifs');

        $this->app->singleton(GifsClient::class, static function (mixed $app): GifsClient {
            /** @var array{api_key?: mixed, base_url?: mixed, timeout?: mixed} $config */
            $config = $app['config']->get('gifs', []);

            $apiKey = is_string($config['api_key'] ?? null) && trim($config['api_key']) !== ''
                ? trim($config['api_key'])
                : null;

            $baseUrl = is_string($config['base_url'] ?? null) && trim($config['base_url']) !== ''
                ? trim($config['base_url'])
                : GifsClient::DEFAULT_BASE_URL;

            $timeout = is_numeric($config['timeout'] ?? null) && (float) $config['timeout'] > 0.0
                ? (float) $config['timeout']
                : GifsClient::DEFAULT_TIMEOUT;

            $transport = method_exists($app, 'bound') && $app->bound(TransportInterface::class)
                ? $app->make(TransportInterface::class)
                : null;

            return new GifsClient(
                apiKey: $apiKey,
                baseUrl: $baseUrl,
                timeout: $timeout,
                transport: $transport instanceof TransportInterface ? $transport : null,
            );
        });

        $this->app->alias(GifsClient::class, 'gifs');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $targetPath = function_exists('config_path')
                ? config_path('gifs.php')
                : $this->app->basePath('config/gifs.php');

            $this->publishes([
                __DIR__ . '/../../config/gifs.php' => $targetPath,
            ], 'gifs-config');
        }
    }
}
