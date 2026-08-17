<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\Auth;
use Valoric\Database;

class AuthTest extends TestCase
{
    private Auth $auth;

    protected function setUp(): void
    {
        $db = Database::connection();
        $db->exec('CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL,
            tier TEXT DEFAULT "starter",
            stripe_customer_id TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )');
        
        $this->auth = new Auth();
    }

    public function testRegisterValidation(): void
    {
        $res = $this->auth->register('invalid-email', '12345678');
        $this->assertArrayHasKey('error', $res);
        $this->assertEquals('Invalid email', $res['error']);

        $resShort = $this->auth->register('valid@test.com', '123');
        $this->assertArrayHasKey('error', $resShort);
        $this->assertEquals('Password must be at least 8 characters', $resShort['error']);
    }

    public function testRegisterAndLoginAndLogout(): void
    {
        $email = 'user_' . uniqid() . '@example.com';
        $password = 'secret123456';

        $reg = $this->auth->register($email, $password);
        $this->assertArrayHasKey('user_id', $reg);
        $this->assertEquals($email, $reg['email']);
        $this->assertEquals($reg['user_id'], $this->auth->currentUserId());

        $this->auth->logout();
        $this->assertNull($this->auth->currentUserId());

        $login = $this->auth->login($email, $password);
        $this->assertArrayHasKey('user_id', $login);
        $this->assertEquals($login['user_id'], $this->auth->currentUserId());
    }
}
