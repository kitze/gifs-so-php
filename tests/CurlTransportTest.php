<?php

declare(strict_types=1);

namespace Kitze\GifsSo\Tests;

use Kitze\GifsSo\Exception\GifsApiException;
use Kitze\GifsSo\GifsClient;
use Kitze\GifsSo\Transport\CurlTransport;
use PHPUnit\Framework\TestCase;

final class CurlTransportTest extends TestCase
{
    public function testThrowsTransportErrorOnUnreachableEndpoint(): void
    {
        $transport = new CurlTransport();

        try {
            $transport->request('GET', 'http://127.0.0.1:1/api/health', [], 1.0);
            self::fail('Expected GifsApiException on connection failure.');
        } catch (GifsApiException $e) {
            self::assertSame(0, $e->statusCode);
            self::assertSame('transport_error', $e->errorCode);
            self::assertStringContainsString('cURL request failed', $e->getMessage());
        }
    }

    public function testPerformsRealHttpRoundtripAndCapturesHeaders(): void
    {
        $socket = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($socket === false) {
            self::markTestSkipped('Could not bind local ephemeral port.');
        }

        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        if (!is_string($address) || $address === '') {
            self::markTestSkipped('Could not determine ephemeral address.');
        }

        $routerScript = tempnam(sys_get_temp_dir(), 'gifs_router_');
        if ($routerScript === false) {
            self::fail('Could not create temporary router script.');
        }

        file_put_contents($routerScript, <<<'PHP'
<?php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($path === '/api/health') {
    header('Content-Type: application/json');
    header('X-Echo-Key: ' . ($_SERVER['HTTP_X_API_KEY'] ?? ''));
    echo json_encode(['ok' => true, 'service' => 'local-test', 'key' => $_SERVER['HTTP_X_API_KEY'] ?? null]);
    return;
}
if ($path === '/api/rest/gifs') {
    http_response_code(429);
    header('Content-Type: application/json');
    header('Retry-After: 17');
    echo json_encode(['error' => 'Rate limit exceeded']);
    return;
}
http_response_code(404);
echo json_encode(['error' => 'Not found']);
PHP);

        $process = proc_open(
            [PHP_BINARY, '-S', $address, $routerScript],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );

        if (!is_resource($process)) {
            @unlink($routerScript);
            self::fail('Failed to start local PHP test server.');
        }

        try {
            // Wait briefly for built-in server to accept connections
            $ready = false;
            for ($i = 0; $i < 40; $i++) {
                $conn = @fsockopen('127.0.0.1', (int) explode(':', $address)[1], $eNo, $eStr, 0.1);
                if (is_resource($conn)) {
                    fclose($conn);
                    $ready = true;
                    break;
                }
                usleep(25_000);
            }

            self::assertTrue($ready, 'Local PHP server did not become ready in time.');

            $client = new GifsClient(
                apiKey: 'gifs_curl_roundtrip_key',
                baseUrl: 'http://' . $address,
                timeout: 3.0,
                transport: new CurlTransport(),
            );

            $health = $client->health();
            self::assertSame(
                ['ok' => true, 'service' => 'local-test', 'key' => 'gifs_curl_roundtrip_key'],
                $health,
            );

            try {
                $client->search('cat');
                self::fail('Expected 429 GifsApiException.');
            } catch (GifsApiException $e) {
                self::assertSame(429, $e->statusCode);
                self::assertSame(17, $e->retryAfter);
                self::assertSame('rate_limit_exceeded', $e->errorCode);
            }
        } finally {
            foreach ($pipes as $pipe) {
                fclose($pipe);
            }
            proc_terminate($process);
            proc_close($process);
            @unlink($routerScript);
        }
    }
}
