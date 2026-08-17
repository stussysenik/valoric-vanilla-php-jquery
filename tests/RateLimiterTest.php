<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\Database;
use Valoric\RateLimiter;

final class RateLimiterTest extends TestCase
{
    private RateLimiter $limiter;

    protected function setUp(): void
    {
        $db = Database::connection();
        $db->exec('CREATE TABLE IF NOT EXISTS rate_limits (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            key_type TEXT NOT NULL,
            key_value TEXT NOT NULL,
            action TEXT NOT NULL,
            window_start INTEGER NOT NULL
        )');
        $db->exec('DELETE FROM rate_limits');

        $this->limiter = new RateLimiter();
    }

    public function testAllowsUnderLimit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $result = $this->limiter->check('register', '1.2.3.4');
            $this->assertNull($result, "Should allow attempt {$i}");
            $this->limiter->record('register', '1.2.3.4');
        }
    }

    public function testBlocksAtLimit(): void
    {
        // 5 allowed per hour per IP
        for ($i = 0; $i < 5; $i++) {
            $this->limiter->check('register', '1.2.3.4');
            $this->limiter->record('register', '1.2.3.4');
        }

        // 6th should be blocked
        $result = $this->limiter->check('register', '1.2.3.4');
        $this->assertNotNull($result);
        $this->assertArrayHasKey('retry_after', $result);
        $this->assertGreaterThan(0, $result['retry_after']);
    }

    public function testRateLimitIsPerIp(): void
    {
        // Fill up one IP
        for ($i = 0; $i < 5; $i++) {
            $this->limiter->check('register', '1.2.3.4');
            $this->limiter->record('register', '1.2.3.4');
        }

        // Different IP should still work
        $result = $this->limiter->check('register', '5.6.7.8');
        $this->assertNull($result);
    }

    public function testEmailLimitBlocksDuplicateRegistration(): void
    {
        // Only 1 per email per hour
        $result1 = $this->limiter->check('register', '1.2.3.4', 'user@test.com');
        $this->assertNull($result1);
        $this->limiter->record('register', '1.2.3.4', 'user@test.com');

        // Same email from different IP — blocked
        $result2 = $this->limiter->check('register', '5.6.7.8', 'user@test.com');
        $this->assertNotNull($result2);
    }

    public function testLoginLimitPerEmail(): void
    {
        // 3 attempts per email per 15 min
        for ($i = 0; $i < 3; $i++) {
            $this->limiter->check('login', '1.2.3.4', 'user@test.com');
            $this->limiter->record('login', '1.2.3.4', 'user@test.com');
        }

        // 4th — blocked
        $result = $this->limiter->check('login', '1.2.3.4', 'user@test.com');
        $this->assertNotNull($result);
    }

    public function testLoginLimitPerIp(): void
    {
        // 10 per IP per 15 min
        for ($i = 0; $i < 10; $i++) {
            $this->limiter->check('login', '1.2.3.4', 'user' . $i . '@test.com');
            $this->limiter->record('login', '1.2.3.4', 'user' . $i . '@test.com');
        }

        // 11th — blocked
        $result = $this->limiter->check('login', '1.2.3.4', 'extra@test.com');
        $this->assertNotNull($result);
    }

    public function testGlobalSessionCap(): void
    {
        $sessId = 'sess-' . bin2hex(random_bytes(16));

        // Use 'render' action which has no specific rule — only the global cap applies.
        // Global cap: 60 per session per minute.
        for ($i = 0; $i < 60; $i++) {
            $result = $this->limiter->check('render', null, null, $sessId);
            $this->assertNull($result, "Should allow global attempt {$i}");
            $this->limiter->record('render', null, null, $sessId);
        }

        // 61st — blocked by global cap
        $result = $this->limiter->check('render', null, null, $sessId);
        $this->assertNotNull($result);
        $this->assertArrayHasKey('retry_after', $result);
    }

    public function testResetClearsLimits(): void
    {
        // Hit the limit
        for ($i = 0; $i < 5; $i++) {
            $this->limiter->check('register', '1.2.3.4');
            $this->limiter->record('register', '1.2.3.4');
        }

        $this->assertNotNull($this->limiter->check('register', '1.2.3.4'));

        // Reset
        $this->limiter->reset('ip', hash('sha256', '1.2.3.4'), 'register');

        // Should work again
        $this->assertNull($this->limiter->check('register', '1.2.3.4'));
    }

    public function testGcRemovesOldEntries(): void
    {
        // Insert an old entry directly
        $db = Database::connection();
        $stmt = $db->prepare(
            'INSERT INTO rate_limits (key_type, key_value, action, window_start) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute(['ip', hash('sha256', 'old'), 'register', time() - 90000]);

        $removed = $this->limiter->gc();
        $this->assertGreaterThanOrEqual(1, $removed);
    }

    public function testRetryAfterIsSet(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->limiter->check('register', '1.2.3.4');
            $this->limiter->record('register', '1.2.3.4');
        }

        $result = $this->limiter->check('register', '1.2.3.4');
        $this->assertNotNull($result);
        $this->assertArrayHasKey('retry_after', $result);
        $this->assertIsInt($result['retry_after']);
        $this->assertGreaterThan(0, $result['retry_after']);
        $this->assertLessThanOrEqual(3600, $result['retry_after']);
    }
}
