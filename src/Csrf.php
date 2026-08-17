<?php

declare(strict_types=1);

namespace Valoric;

use PDO;

/**
 * CSRF token manager.
 *
 * Tokens follow the format: csrf-[a-zA-Z0-9]{32}
 * Bound to a session. Rotated on login and after every state change.
 */
class Csrf
{
    public const TOKEN_PREFIX = 'csrf-';
    private const TOKEN_BYTES = 16; // 16 bytes → 32 hex chars

    /**
     * Generate a new CSRF token with full entropy.
     */
    public static function generate(): string
    {
        return self::TOKEN_PREFIX . bin2hex(random_bytes(self::TOKEN_BYTES));
    }

    /**
     * Validate a token against the expected value.
     * Uses timing-safe comparison to prevent timing attacks.
     */
    public static function validate(?string $provided, string $expected): bool
    {
        if ($provided === null || $expected === '') {
            return false;
        }
        if (!str_starts_with($provided, self::TOKEN_PREFIX)) {
            return false;
        }
        if (strlen($provided) !== strlen(self::TOKEN_PREFIX) + 32) {
            return false;
        }
        return hash_equals($expected, $provided);
    }

    /**
     * Check if a token has the correct format (without comparing).
     */
    public static function isValidFormat(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }
        return (bool) preg_match('/^' . preg_quote(self::TOKEN_PREFIX, '/') . '[a-f0-9]{32}$/', $token);
    }
}
