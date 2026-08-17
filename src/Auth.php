<?php

declare(strict_types=1);

namespace Valoric;

use PDO;

class Auth
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function register(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'Invalid email'];
        }
        if (strlen($password) < 8) {
            return ['error' => 'Password must be at least 8 characters'];
        }

        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['error' => 'Email already exists'];
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
        $stmt->execute([$email, $hash]);

        $userId = (int) $this->db->lastInsertId();
        $this->createSession($userId, $email);

        return ['user_id' => $userId, 'email' => $email, 'tier' => 'starter'];
    }

    public function login(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        $stmt = $this->db->prepare('SELECT id, email, password_hash, tier FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['error' => 'Invalid credentials'];
        }

        $this->createSession((int) $user['id'], $user['email']);

        return ['user_id' => (int) $user['id'], 'email' => $user['email'], 'tier' => $user['tier']];
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    public function currentUserId(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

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

    public function getUser(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, email, tier, stripe_customer_id, created_at FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function updateTier(int $userId, string $tier): void
    {
        $stmt = $this->db->prepare('UPDATE users SET tier = ? WHERE id = ?');
        $stmt->execute([$tier, $userId]);
    }

    public function updateStripeCustomer(int $userId, string $customerId): void
    {
        $stmt = $this->db->prepare('UPDATE users SET stripe_customer_id = ? WHERE id = ?');
        $stmt->execute([$customerId, $userId]);
    }

    private function createSession(int $userId, string $email): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        $_SESSION['email'] = $email;
        $_SESSION['created_at'] = time();
    }
}
