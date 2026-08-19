<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\Database;

/**
 * HTTP-level tests for the recipe → publish → live-URL loop.
 * Spins the real api.php front controller so auth gating, the publish
 * contract, and on-disk artifact are all proven end-to-end.
 */
final class RecipePublishApiTest extends TestCase
{
    private static string $base;
    private static $proc;
    private static string $tmpDir;

    public static function setUpBeforeClass(): void
    {
        self::$tmpDir = sys_get_temp_dir() . '/valoric-pubtest-' . uniqid();
        mkdir(self::$tmpDir, 0755, true);
        // Isolate published sites + db under a temp dir so we never touch the real one.
        mkdir(self::$tmpDir . '/sites', 0755, true);
        putenv('DB_PATH=' . self::$tmpDir . '/valoric.sqlite');

        $port = 8099;
        self::$base = "http://127.0.0.1:{$port}";
        // Point the server process at an isolated SQLite db so we never touch the real one.
        $dbPath = self::$tmpDir . '/valoric.sqlite';
        $cmd = sprintf(
            'DB_PATH=%s php -S 127.0.0.1:%d -t %s %s > %s 2>&1 & echo $!',
            escapeshellarg($dbPath),
            $port,
            escapeshellarg(dirname(__DIR__) . '/public'),
            escapeshellarg(dirname(__DIR__) . '/public/router.php'),
            escapeshellarg(self::$tmpDir . '/server.log')
        );
        // Reset the cached connection and point the in-process singleton at the
        // isolated db (matches the server process above), regardless of test order.
        putenv('DB_PATH=' . $dbPath);
        Database::resetConnection();
        self::$proc = trim(shell_exec($cmd));
        // Wait for server
        for ($i = 0; $i < 40; $i++) {
            usleep(250000);
            @file_get_contents(self::$base . '/');
            $h = http_get_last_response_headers();
            if ($h !== null && strpos($h[0] ?? '', '200') !== false) {
                break;
            }
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$proc) {
            posix_kill((int) self::$proc, 9);
        }
        // Recursive delete of temp dir
        $it = new \RecursiveDirectoryIterator(self::$tmpDir, \RecursiveDirectoryIterator::SKIP_DOTS);
        $files = new \RecursiveIteratorIterator($it, \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $f) {
            $f->isDir() ? rmdir($f->getRealPath()) : unlink($f->getRealPath());
        }
        rmdir(self::$tmpDir);
        putenv('DB_PATH');
    }

    protected function setUp(): void
    {
        Database::connection()->exec('DELETE FROM sites');
        Database::connection()->exec('DELETE FROM projects');
        Database::connection()->exec('DELETE FROM workspaces');
        Database::connection()->exec('DELETE FROM users');
    }

    private function post(array $data, ?array $cookies = null): array
    {
        $headers = ['Content-Type: application/json'];
        if ($cookies) {
            $headers[] = 'Cookie: ' . implode('; ', $cookies);
        }
        return $this->request('POST', json_encode($data), $headers);
    }

    private function request(string $method, string $content, array $headers): array
    {
        $ctx = stream_context_create(['http' => ['method' => $method, 'header' => $headers, 'content' => $content, 'ignore_errors' => true]]);
        $raw = file_get_contents(self::$base . '/api.php', false, $ctx);
        $respHeaders = http_get_last_response_headers();
        $status = 0;
        foreach ($respHeaders ?? [] as $h) {
            if (preg_match('#HTTP/\d\.\d\s+(\d+)#', $h, $m)) {
                $status = (int) $m[1];
            }
        }
        return ['status' => $status, 'body' => json_decode($raw ?: '', true) ?? [], 'cookies' => $this->parseCookies($respHeaders ?? [])];
    }

    private function parseCookies(array $headers): array
    {
        $cookies = [];
        foreach ($headers as $h) {
            if (preg_match_all('/Set-Cookie:\s*([^=]+)=([^;]+)/', $h, $m)) {
                foreach ($m[1] as $i => $name) {
                    $cookies[trim($name)] = $m[2][$i];
                }
            }
        }
        return $cookies;
    }

    public function testPublishRequiresAuth(): void
    {
        $res = $this->post([
            'action' => 'recipe-publish',
            'recipe_id' => 'bistro-signal',
            'business' => 'Bella Notte',
            'description' => 'A cozy Italian restaurant',
        ]);
        $this->assertEquals(401, $res['status']);
        $this->assertArrayHasKey('error', $res['body']);
    }

    public function testPublishReturnsLiveUrlAndWritesSite(): void
    {
        // Register → session cookie
        $reg = $this->post([
            'action' => 'register',
            'email' => 'pub@test.dev',
            'password' => 'secret123',
        ]);
        $this->assertArrayHasKey('valoric_sess', $reg['cookies'], 'registration should set a session cookie');
        $cookieHeader = 'valoric_sess=' . $reg['cookies']['valoric_sess'];

        // Get CSRF token
        $me = $this->post(['action' => 'me'], [$cookieHeader]);
        $csrf = $me['body']['csrf_token'] ?? '';
        $this->assertNotEmpty($csrf);

        $res = $this->post([
            'action' => 'recipe-publish',
            'recipe_id' => 'bistro-signal',
            'business' => 'Bella Notte',
            'description' => 'A cozy Italian restaurant in Brooklyn serving handmade pasta',
            'email' => 'hello@bellanotte.dev',
            'location' => 'Brooklyn, NY',
        ], [$cookieHeader]);

        // CSRF-protected action needs the token in header — re-send with it
        if ($res['status'] === 403) {
            $csrf = $this->post(['action' => 'me'], [$cookieHeader])['body']['csrf_token'];
            $res = $this->request('POST', json_encode([
                'action' => 'recipe-publish',
                'recipe_id' => 'bistro-signal',
                'business' => 'Bella Notte',
                'description' => 'A cozy Italian restaurant in Brooklyn serving handmade pasta',
                'email' => 'hello@bellanotte.dev',
                'location' => 'Brooklyn, NY',
            ]), ['Content-Type: application/json', 'Cookie: ' . $cookieHeader, 'X-Csrf-Token: ' . $csrf]);
        }

        $this->assertEquals(200, $res['status'], 'publish should succeed: ' . json_encode($res['body']));
        $this->assertEquals('published', $res['body']['status']);
        $this->assertNotEmpty($res['body']['subdomain']);
        $this->assertStringContainsString($res['body']['subdomain'], $res['body']['url']);

        // Site file on disk
        $siteFile = dirname(__DIR__) . '/public/sites/' . $res['body']['subdomain'] . '/index.html';
        $this->assertFileExists($siteFile);
        $this->assertStringContainsString('Bella Notte', file_get_contents($siteFile));

        // Live URL actually serves the site through the router
        $live = file_get_contents(self::$base . '/sites/' . $res['body']['subdomain'] . '/');
        $this->assertStringContainsString('Bella Notte', $live);

        // Cleanup published artifact
        @unlink($siteFile);
        @rmdir(dirname($siteFile));
    }

    public function testPublishEnforcesTierLimit(): void
    {
        $reg = $this->post(['action' => 'register', 'email' => 'limit@test.dev', 'password' => 'secret123']);
        $this->assertArrayHasKey('valoric_sess', $reg['cookies'], 'registration should set a session cookie');
        $cookieHeader = 'valoric_sess=' . $reg['cookies']['valoric_sess'];
        $payload = ['action' => 'recipe-publish', 'recipe_id' => 'bistro-signal', 'business' => 'Biz', 'description' => 'Desc'];

        // CSRF rotates after every state-changing request, so fetch a fresh token per publish.
        $csrf = function () use ($cookieHeader) {
            $me = $this->post(['action' => 'me'], [$cookieHeader]);

            return $me['body']['csrf_token'];
        };

        // Starter limit = 3; publish 3, then 4th must be blocked with 402.
        for ($i = 0; $i < 3; $i++) {
            $res = $this->request('POST', json_encode($payload), ['Content-Type: application/json', 'Cookie: ' . $cookieHeader, 'X-Csrf-Token: ' . $csrf()]);
            $this->assertEquals(200, $res['status'], "publish #{$i} should succeed");
        }
        $res = $this->request('POST', json_encode($payload), ['Content-Type: application/json', 'Cookie: ' . $cookieHeader, 'X-Csrf-Token: ' . $csrf()]);
        $this->assertEquals(402, $res['status'], '4th publish should hit starter limit with 402');

        // Cleanup any published artifacts
        $sitesDir = dirname(__DIR__) . '/public/sites';
        foreach (glob($sitesDir . '/site-*') as $d) {
            @unlink($d . '/index.html');
            @rmdir($d);
        }
    }

}
