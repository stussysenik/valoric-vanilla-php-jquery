<?php

declare(strict_types=1);

namespace Valoric;

use PDO;

/**
 * Session manager — DB-backed sessions with idle timeout and hard expiry.
 *
 * Session ID format: sess-[a-zA-Z0-9]{32}
 * - Hard expiry: 30 days from creation
 * - Idle timeout: 2 hours from last activity
 * - Whichever comes first wins
 */
class Session
{
    private PDO $db;

    public const ID_PREFIX = 'sess-';
    private const ID_BYTES = 16; // 16 bytes → 32 hex chars
    public const HARD_EXPIRY_DAYS = 30;
    public const IDLE_TIMEOUT_SECONDS = 7200; // 2 hours

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Generate a new cryptographically secure session ID.
     */
    public static function generateId(): string
    {
        return self::ID_PREFIX . bin2hex(random_bytes(self::ID_BYTES));
    }

    /**
     * Validate session ID format.
     */
    public static function isValidIdFormat(?string $id): bool
    {
        if ($id === null || $id === '') {
            return false;
        }
        return (bool) preg_match('/^' . preg_quote(self::ID_PREFIX, '/') . '[a-f0-9]{32}$/', $id);
    }

    /**
     * Create a new session for a user in a workspace.
     */
    public function create(int $userId, int $workspaceId): array
    {
        $sessionId = self::generateId();
        $csrfToken = Csrf::generate();
        $now = time();
        $expiresAt = $now + (self::HARD_EXPIRY_DAYS * 86400);

        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ipHash = hash('sha256', $ip);
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $uaHash = hash('sha256', $ua);

        $stmt = $this->db->prepare(
            'INSERT INTO sessions (id, user_id, workspace_id, csrf_token,
             ip_hash, user_agent_hash, created_at, last_activity_at, expires_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $sessionId,
            $userId,
            $workspaceId,
            $csrfToken,
            $ipHash,
            $uaHash,
            $now,
            $now,
            $expiresAt,
        ]);

        return [
            'session_id' => $sessionId,
            'csrf_token' => $csrfToken,
            'user_id' => $userId,
            'workspace_id' => $workspaceId,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Look up a session by ID without validation.
     */
    public function find(string $sessionId): ?array
    {
        if (!self::isValidIdFormat($sessionId)) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT * FROM sessions WHERE id = ?');
        $stmt->execute([$sessionId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Validate a session: check expiry and idle timeout.
     * If valid, refreshes last_activity_at. Returns the session or null.
     */
    public function validate(string $sessionId): ?array
    {
        $session = $this->find($sessionId);
        if ($session === null) {
            return null;
        }

        $now = time();

        // Check hard expiry
        if ((int) $session['expires_at'] < $now) {
            $this->destroy($sessionId);
            return null;
        }

        // Check idle timeout
        $idleCutoff = $now - self::IDLE_TIMEOUT_SECONDS;
        if ((int) $session['last_activity_at'] < $idleCutoff) {
            $this->destroy($sessionId);
            return null;
        }

        // Refresh last_activity_at
        $update = $this->db->prepare('UPDATE sessions SET last_activity_at = ? WHERE id = ?');
        $update->execute([$now, $sessionId]);
        $session['last_activity_at'] = $now;

        return $session;
    }

    /**
     * Get the CSRF token for a session (without full validation).
     */
    public function getCsrfToken(string $sessionId): ?string
    {
        $session = $this->find($sessionId);
        return $session['csrf_token'] ?? null;
    }

    /**
     * Rotate the CSRF token for a session. Returns the new token.
     */
    public function rotateCsrf(string $sessionId): string
    {
        $newToken = Csrf::generate();
        $stmt = $this->db->prepare('UPDATE sessions SET csrf_token = ? WHERE id = ?');
        $stmt->execute([$newToken, $sessionId]);
        return $newToken;
    }

    /**
     * Update the session's workspace_id (e.g. when switching workspaces).
     */
    public function setWorkspace(string $sessionId, int $workspaceId): bool
    {
        $stmt = $this->db->prepare('UPDATE sessions SET workspace_id = ? WHERE id = ?');
        $stmt->execute([$workspaceId, $sessionId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Touch the session to update last_activity_at (extend idle timeout).
     */
    public function touch(string $sessionId): bool
    {
        $stmt = $this->db->prepare('UPDATE sessions SET last_activity_at = ? WHERE id = ?');
        $stmt->execute([time(), $sessionId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Destroy a session permanently.
     */
    public function destroy(string $sessionId): void
    {
        $stmt = $this->db->prepare('DELETE FROM sessions WHERE id = ?');
        $stmt->execute([$sessionId]);
    }

    /**
     * Destroy all sessions for a user.
     */
    public function destroyAllForUser(int $userId): void
    {
        $stmt = $this->db->prepare('DELETE FROM sessions WHERE user_id = ?');
        $stmt->execute([$userId]);
    }

    /**
     * Garbage-collect expired sessions.
     */
    public function gc(): int
    {
        $now = time();
        $idleCutoff = $now - self::IDLE_TIMEOUT_SECONDS;
        $stmt = $this->db->prepare(
            'DELETE FROM sessions WHERE expires_at < ? OR last_activity_at < ?'
        );
        $stmt->execute([$now, $idleCutoff]);
        return $stmt->rowCount();
    }

    /**
     * Set the session cookie.
     */
    public function setCookie(string $sessionId): void
    {
        $isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

        setcookie(self::cookieName(), $sessionId, [
            'expires' => time() + (self::HARD_EXPIRY_DAYS * 86400),
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /**
     * Clear the session cookie.
     */
    public function clearCookie(): void
    {
        $isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

        setcookie(self::cookieName(), '', [
            'expires' => time() - 42000,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE[self::cookieName()]);
    }

    /**
     * Get the session ID from the cookie.
     */
    public function getCookieId(): ?string
    {
        $id = $_COOKIE[self::cookieName()] ?? null;
        return self::isValidIdFormat($id) ? $id : null;
    }

    /**
     * The cookie name for the session ID.
     */
    public static function cookieName(): string
    {
        return 'valoric_sess';
    }
}
