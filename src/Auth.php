<?php

declare(strict_types=1);

namespace Valoric;

use PDO;

/**
 * Auth — authentication with DB-backed sessions, CSRF, rate limiting, and ownership.
 *
 * Session lifecycle:
 *   - Register → creates user, workspace, session → returns csrf_token
 *   - Login → validates credentials → creates session → returns csrf_token
 *   - Every request → validates session from cookie → enforces CSRF for state changes
 *   - Logout → destroys session → clears cookie
 */
class Auth
{
    private PDO $db;
    private Session $session;
    private Workspace $workspace;
    private RateLimiter $rateLimiter;

    /**
     * The workspace ID for the current request (from session).
     */
    private ?int $workspaceId = null;

    /**
     * The user ID for the current request (from session).
     */
    private ?int $userId = null;

    /**
     * The current session record (if any).
     */
    private ?array $sessionRecord = null;

    public function __construct()
    {
        $this->db = Database::connection();
        $this->session = new Session();
        $this->workspace = new Workspace();
        $this->rateLimiter = new RateLimiter();
        $this->bootstrapSession();
    }

    /**
     * Resolve the current session from the cookie.
     */
    private function bootstrapSession(): void
    {
        $cookieId = $this->session->getCookieId();
        if ($cookieId !== null) {
            $record = $this->session->validate($cookieId);
            if ($record !== null) {
                $this->sessionRecord = $record;
                $this->userId = (int) $record['user_id'];
                $this->workspaceId = (int) $record['workspace_id'];
            }
        }
    }

    /**
     * Register a new user. Creates workspace + session.
     *
     * @return array{user_id?: int, email?: string, tier?: string, workspace_id?: int, csrf_token?: string, error?: string, field?: string}
     */
    public function register(string $email, string $password): array
    {
        $email = strtolower(trim($email));

        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            return ['error' => 'Invalid email'];
        }

        // Validate password length
        if (strlen($password) < 8) {
            return ['error' => 'Password must be at least 8 characters'];
        }
        if (strlen($password) > 128) {
            return ['error' => 'Password must be at most 128 characters'];
        }

        // Check uniqueness
        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['error' => 'Email already exists'];
        }

        // Hash password (bcrypt, cost 12)
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        // Insert user
        $stmt = $this->db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
        $stmt->execute([$email, $hash]);
        $userId = (int) $this->db->lastInsertId();

        // Create a workspace
        $ws = $this->workspace->create($userId);

        // Create a session
        $sessionData = $this->session->create($userId, $ws['id']);
        $this->session->setCookie($sessionData['session_id']);

        $this->userId = $userId;
        $this->workspaceId = $ws['id'];
        $this->sessionRecord = $this->session->find($sessionData['session_id']);

        return [
            'user_id' => $userId,
            'email' => $email,
            'tier' => 'starter',
            'workspace_id' => $ws['id'],
            'csrf_token' => $sessionData['csrf_token'],
        ];
    }

    /**
     * Authenticate and create a session.
     *
     * @return array{user_id?: int, email?: string, tier?: string, workspace_id?: int, csrf_token?: string, error?: string}
     */
    public function login(string $email, string $password): array
    {
        $email = strtolower(trim($email));

        $stmt = $this->db->prepare('SELECT id, email, password_hash, tier FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['error' => 'Invalid credentials'];
        }

        // Reset rate limits for this email
        $this->rateLimiter->reset('email', $email, 'login');

        // Get user's default workspace
        $ws = $this->workspace->getDefaultForUser((int) $user['id']);
        if ($ws === null) {
            $ws = $this->workspace->create((int) $user['id']);
        }

        // Destroy any existing sessions for this user (single session)
        $this->session->destroyAllForUser((int) $user['id']);

        // Create fresh session
        $sessionData = $this->session->create((int) $user['id'], (int) $ws['id']);
        $this->session->setCookie($sessionData['session_id']);

        $this->userId = (int) $user['id'];
        $this->workspaceId = (int) $ws['id'];
        $this->sessionRecord = $this->session->find($sessionData['session_id']);

        return [
            'user_id' => (int) $user['id'],
            'email' => $user['email'],
            'tier' => $user['tier'],
            'workspace_id' => (int) $ws['id'],
            'csrf_token' => $sessionData['csrf_token'],
        ];
    }

    /**
     * Log out — destroy session and clear cookie.
     */
    public function logout(): void
    {
        $cookieId = $this->session->getCookieId();
        if ($cookieId !== null) {
            $this->session->destroy($cookieId);
        }
        $this->session->clearCookie();

        $this->userId = null;
        $this->workspaceId = null;
        $this->sessionRecord = null;
    }

    /**
     * Get the current user ID from the session, or null.
     */
    public function currentUserId(): ?int
    {
        return $this->userId;
    }

    /**
     * Get the current workspace ID from the session, or null.
     */
    public function currentWorkspaceId(): ?int
    {
        return $this->workspaceId;
    }

    /**
     * Require authentication. Returns the user ID or halts with 401.
     */
    public function requireAuth(): int
    {
        $id = $this->currentUserId();
        if ($id === null) {
            http_response_code(401);
            echo json_encode(['error' => 'Authentication required']);
            exit;
        }
        return $id;
    }

    /**
     * Require a valid session. Returns the session record or halts with 401.
     */
    public function requireSession(): array
    {
        if ($this->sessionRecord === null) {
            http_response_code(401);
            echo json_encode(['error' => 'Authentication required']);
            exit;
        }
        return $this->sessionRecord;
    }

    /**
     * Validate a CSRF token against the current session.
     * Returns true if valid, false otherwise.
     */
    public function validateCsrf(?string $token): bool
    {
        if ($this->sessionRecord === null) {
            return false;
        }
        $expected = $this->sessionRecord['csrf_token'] ?? '';
        return Csrf::validate($token, $expected);
    }

    /**
     * Require a valid CSRF token. Halts with 403 on failure.
     */
    public function requireCsrf(?string $token): void
    {
        if (!$this->validateCsrf($token)) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid or missing CSRF token']);
            exit;
        }
    }

    /**
     * Rotate the CSRF token after a state-changing operation.
     * Returns the new token, or null if no session.
     */
    public function rotateCsrfToken(): ?string
    {
        if ($this->sessionRecord === null) {
            return null;
        }
        $sessionId = $this->sessionRecord['id'];
        $newToken = $this->session->rotateCsrf($sessionId);
        $this->sessionRecord['csrf_token'] = $newToken;
        return $newToken;
    }

    /**
     * Get the current CSRF token (for embedding in responses).
     */
    public function csrfToken(): ?string
    {
        if ($this->sessionRecord === null) {
            return null;
        }
        return $this->sessionRecord['csrf_token'] ?? null;
    }

    /**
     * Get user record.
     */
    public function getUser(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, email, tier, stripe_customer_id, created_at FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Update user tier.
     */
    public function updateTier(int $userId, string $tier): void
    {
        $stmt = $this->db->prepare('UPDATE users SET tier = ? WHERE id = ?');
        $stmt->execute([$tier, $userId]);
    }

    /**
     * Update Stripe customer ID.
     */
    public function updateStripeCustomer(int $userId, string $customerId): void
    {
        $stmt = $this->db->prepare('UPDATE users SET stripe_customer_id = ? WHERE id = ?');
        $stmt->execute([$customerId, $userId]);
    }

    /**
     * Access the rate limiter for manual checks.
     */
    public function rateLimiter(): RateLimiter
    {
        return $this->rateLimiter;
    }

    /**
     * Access the session manager.
     */
    public function sessionManager(): Session
    {
        return $this->session;
    }

    /**
     * Get the full session record (for ownership checks).
     */
    public function sessionRecord(): ?array
    {
        return $this->sessionRecord;
    }
}
