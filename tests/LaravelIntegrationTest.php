<?php

declare(strict_types=1);

namespace Illuminate\Support {
    if (!class_exists(ServiceProvider::class)) {
        abstract class ServiceProvider
        {
            /** @var array<string, array<string, string>> */
            public static array $publishedGroups = [];

            public function __construct(
                protected mixed $app,
            ) {
            }

            protected function mergeConfigFrom(string $path, string $key): void
            {
                /** @var array<string, mixed> $defaults */
                $defaults = require $path;
                $existing = $this->app['config']->get($key, []);
                $this->app['config']->set($key, array_merge($defaults, is_array($existing) ? $existing : []));
            }

            /**
             * @param array<string, string> $paths
             */
            protected function publishes(array $paths, mixed $groups = null): void
            {
                $group = is_string($groups) ? $groups : 'default';
                self::$publishedGroups[$group] = $paths;
            }
        }
    }
}

namespace Illuminate\Support\Facades {
    if (!class_exists(Facade::class)) {
        abstract class Facade
        {
            abstract protected static function getFacadeAccessor(): string;

            public static function resolveAccessorForTest(): string
            {
                return static::getFacadeAccessor();
            }
        }
    }
}

namespace {
    if (!function_exists('env')) {
        function env(string $key, mixed $default = null): mixed
        {
            $value = getenv($key);

            return $value === false ? $default : $value;
        }
    }
}

namespace Kitze\GifsSo\Tests {
    use ArrayAccess;
    use Illuminate\Support\ServiceProvider;
    use Kitze\GifsSo\GifsClient;
    use Kitze\GifsSo\Laravel\Facades\Gifs;
    use Kitze\GifsSo\Laravel\GifsServiceProvider;
    use Kitze\GifsSo\Tests\Support\FakeTransport;
    use Kitze\GifsSo\Transport\TransportInterface;
    use PHPUnit\Framework\TestCase;

    final class LaravelIntegrationTest extends TestCase
    {
        public function testServiceProviderRegistersSingletonPublishesConfigAndFacadeResolvesClient(): void
        {
            ServiceProvider::$publishedGroups = [];

            $config = new class {
                /** @var array<string, mixed> */
                private array $items = [
                    'gifs' => [
                        'api_key' => 'gifs_laravel_key',
                        'base_url' => 'https://custom.gifs.so',
                        'timeout' => 15,
                    ],
                ];

                public function get(string $key, mixed $default = null): mixed
                {
                    return $this->items[$key] ?? $default;
                }

                public function set(string $key, mixed $value): void
                {
                    $this->items[$key] = $value;
                }
            };

            $fakeTransport = new FakeTransport();
            $fakeTransport->queueJson(['ok' => true]);

            $app = new class($config, $fakeTransport) implements ArrayAccess {
                /** @var array<string, callable> */
                public array $singletons = [];

                /** @var array<string, string> */
                public array $aliases = [];

                /** @var array<string, mixed> */
                private array $instances = [];

                public function __construct(
                    private readonly object $config,
                    TransportInterface $transport,
                ) {
                    $this->instances[TransportInterface::class] = $transport;
                }

                public function singleton(string $abstract, callable $concrete): void
                {
                    $this->singletons[$abstract] = $concrete;
                }

                public function alias(string $abstract, string $alias): void
                {
                    $this->aliases[$alias] = $abstract;
                }

                public function bound(string $abstract): bool
                {
                    return isset($this->instances[$abstract]) || isset($this->singletons[$abstract]);
                }

                public function make(string $abstract): mixed
                {
                    if (isset($this->aliases[$abstract])) {
                        $abstract = $this->aliases[$abstract];
                    }

                    if (!isset($this->instances[$abstract]) && isset($this->singletons[$abstract])) {
                        $this->instances[$abstract] = ($this->singletons[$abstract])($this);
                    }

                    return $this->instances[$abstract];
                }

                public function runningInConsole(): bool
                {
                    return true;
                }

                public function basePath(string $path = ''): string
                {
                    return '/tmp/laravel-app/' . ltrim($path, '/');
                }

                public function offsetExists(mixed $offset): bool
                {
                    return $offset === 'config';
                }

                public function offsetGet(mixed $offset): mixed
                {
                    return $offset === 'config' ? $this->config : null;
                }

                public function offsetSet(mixed $offset, mixed $value): void
                {
                }

                public function offsetUnset(mixed $offset): void
                {
                }
            };

            $provider = new GifsServiceProvider($app);
            $provider->register();
            $provider->boot();

            self::assertSame(GifsClient::class, $app->aliases['gifs'] ?? null);
            self::assertSame(GifsClient::class, Gifs::resolveAccessorForTest());

            /** @var GifsClient $clientA */
            $clientA = $app->make(GifsClient::class);
            /** @var GifsClient $clientB */
            $clientB = $app->make('gifs');

            self::assertSame($clientA, $clientB);
            self::assertSame('https://custom.gifs.so', $clientA->baseUrl());
            self::assertSame(15.0, $clientA->timeout());
            self::assertTrue($clientA->hasApiKey());
            self::assertSame(['ok' => true], $clientA->health());

            self::assertArrayHasKey('gifs-config', ServiceProvider::$publishedGroups);
            $published = ServiceProvider::$publishedGroups['gifs-config'];
            self::assertSame(['/tmp/laravel-app/config/gifs.php'], array_values($published));
        }
    }
}
