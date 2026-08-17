<?php

declare(strict_types=1);

namespace Valoric;

use PDO;

/**
 * Rate limiter — sliding-window counters stored in SQLite.
 *
 * Keyed by IP hash, email, email, or session ID. Enforces per-action
 * and global per-session caps. Returns retry-after seconds on hit.
 */
class RateLimiter
{
    private PDO $db;

    /**
     * Rate limit rules per action.
     * Each rule: [key_type, window_seconds, max_requests]
     *
     * @var array<string, array<int, array{0: string, 1: int, 2: int}>>
     */
    private const RULES = [
        'register' => [
            ['ip', 3600, 5],
            ['email', 3600, 1],
        ],
        'login' => [
            ['ip', 900, 10],
            ['email', 900, 3],
        ],
        'generate' => [
            ['session', 60, 5],
        ],
        'refine' => [
            ['session', 60, 3],
        ],
        'project-create' => [
            ['session', 60, 10],
        ],
        'project-update' => [
            ['session', 60, 30],
        ],
        'subscribe' => [
            ['session', 3600, 3],
        ],
        'global' => [
            ['session', 60, 60],
        ],
    ];

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Check if an action is rate-limited.
     *
     * Returns null if the request is allowed.
     * Returns ['retry_after' => int, 'key' => string] if limited.
     */
    public function check(
        string $action,
        ?string $ip = null,
        ?string $email = null,
        ?string $sessionId = null
    ): ?array {
        // Check action-specific rules
        $rules = self::RULES[$action] ?? [];
        foreach ($rules as [$keyType, $window, $max]) {
            $keyValue = $this->resolveKeyValue($keyType, $ip, $email, $sessionId);
            if ($keyValue === null) {
                continue;
            }
            $limited = $this->isLimited($keyType, $keyValue, $action, $window, $max);
            if ($limited !== null) {
                return ['retry_after' => $limited, 'key' => $keyType . ':' . $keyValue];
            }
        }

        // Check global per-session cap if session present
        if ($sessionId !== null && isset(self::RULES['global'])) {
            foreach (self::RULES['global'] as [$keyType, $window, $max]) {
                $keyValue = $this->resolveKeyValue($keyType, $ip, $email, $sessionId);
                if ($keyValue === null) {
                    continue;
                }
                $limited = $this->isLimited($keyType, $keyValue, 'global', $window, $max);
                if ($limited !== null) {
                    return ['retry_after' => $limited, 'key' => $keyType . ':' . $keyValue];
                }
            }
        }

        return null;
    }

    /**
     * Record a request hit for all applicable keys.
     */
    public function record(
        string $action,
        ?string $ip = null,
        ?string $email = null,
        ?string $sessionId = null
    ): void {
        $now = time();
        $keys = $this->buildKeys($action, $ip, $email, $sessionId);

        $stmt = $this->db->prepare(
            'INSERT INTO rate_limits (key_type, key_value, action, window_start) VALUES (?, ?, ?, ?)'
        );
        foreach ($keys as [$type, $value, $actionVal]) {
            $stmt->execute([$type, $value, $actionVal, $now]);
        }
    }

    /**
     * Build all rate-limit keys for an action (including global).
     *
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private function buildKeys(
        string $action,
        ?string $ip,
        ?string $email,
        ?string $sessionId
    ): array {
        $keys = [];
        $rules = self::RULES[$action] ?? [];
        foreach ($rules as [$keyType]) {
            $value = $this->resolveKeyValue($keyType, $ip, $email, $sessionId);
            if ($value !== null) {
                $keys[] = [$keyType, $value, $action];
            }
        }
        // Also record against global bucket
        if ($sessionId !== null) {
            $keys[] = ['session', $sessionId, 'global'];
        }
        // Deduplicate
        $seen = [];
        $unique = [];
        foreach ($keys as $k) {
            $sig = $k[0] . ':' . $k[1] . ':' . $k[2];
            if (!isset($seen[$sig])) {
                $seen[$sig] = true;
                $unique[] = $k;
            }
        }
        return $unique;
    }

    /**
     * Resolve the raw key value for a key type.
     */
    private function resolveKeyValue(
        string $keyType,
        ?string $ip,
        ?string $email,
        ?string $sessionId
    ): ?string {
        return match ($keyType) {
            'ip' => $ip !== null ? hash('sha256', $ip) : null,
            'email' => $email !== null ? strtolower(trim($email)) : null,
            'session' => $sessionId,
            default => null,
        };
    }

    /**
     * Check if a specific key is over its limit.
     * Returns seconds until reset, or null if allowed.
     */
    private function isLimited(
        string $keyType,
        string $keyValue,
        string $action,
        int $window,
        int $max
    ): ?int {
        $cutoff = time() - $window;

        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM rate_limits
             WHERE key_type = ? AND key_value = ? AND action = ? AND window_start > ?'
        );
        $stmt->execute([$keyType, $keyValue, $action, $cutoff]);
        $count = (int) $stmt->fetchColumn();

        if ($count >= $max) {
            // Find earliest window_start to calculate retry_after
            $stmt = $this->db->prepare(
                'SELECT MIN(window_start) FROM rate_limits
                 WHERE key_type = ? AND key_value = ? AND action = ? AND window_start > ?'
            );
            $stmt->execute([$keyType, $keyValue, $action, $cutoff]);
            $earliest = (int) $stmt->fetchColumn();
            return max(1, ($earliest + $window) - time());
        }

        return null;
    }

    /**
     * Reset rate limits for a specific key (e.g. on successful login).
     */
    public function reset(string $keyType, string $keyValue, string $action): void
    {
        $stmt = $this->db->prepare(
            'DELETE FROM rate_limits WHERE key_type = ? AND key_value = ? AND action = ?'
        );
        $stmt->execute([$keyType, $keyValue, $action]);
    }

    /**
     * Clean up expired entries.
     */
    public function gc(): int
    {
        $cutoff = time() - 86400;
        $stmt = $this->db->prepare('DELETE FROM rate_limits WHERE window_start < ?');
        $stmt->execute([$cutoff]);
        return $stmt->rowCount();
    }
}
