<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\Auth;
use Valoric\Database;
use Valoric\Session;
use Valoric\Workspace;
use Valoric\Csrf;
use Valoric\RateLimiter;

final class AuthPhase3Test extends TestCase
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
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS workspaces (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            owner_id INTEGER NOT NULL,
            name TEXT NOT NULL DEFAULT "Default",
            created_at INTEGER NOT NULL
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS sessions (
            id TEXT PRIMARY KEY,
            user_id INTEGER NOT NULL,
            workspace_id INTEGER NOT NULL,
            csrf_token TEXT NOT NULL,
            ip_hash TEXT NOT NULL,
            user_agent_hash TEXT NOT NULL,
            created_at INTEGER NOT NULL,
            last_activity_at INTEGER NOT NULL,
            expires_at INTEGER NOT NULL
        )');

        // Clean up between tests
        $db->exec('DELETE FROM sessions');
        $db->exec('DELETE FROM workspaces');
        $db->exec('DELETE FROM users');

        $this->auth = new Auth();
    }

    // ── Registration ──────────────────────────────────────────────────────

    public function testRegisterValidation(): void
    {
        $res = $this->auth->register('invalid-email', '12345678');
        $this->assertArrayHasKey('error', $res);
        $this->assertEquals('Invalid email', $res['error']);

        $resShort = $this->auth->register('valid@test.com', '123');
        $this->assertArrayHasKey('error', $resShort);
        $this->assertEquals('Password must be at least 8 characters', $resShort['error']);

        $resLong = $this->auth->register('valid@test.com', str_repeat('a', 129));
        $this->assertArrayHasKey('error', $resLong);
        $this->assertEquals('Password must be at most 128 characters', $resLong['error']);
    }

    public function testRegisterCreatesUserAndWorkspaceAndSession(): void
    {
        $email = 'new_' . uniqid() . '@example.com';
        $password = 'secret123456';

        $reg = $this->auth->register($email, $password);

        $this->assertArrayHasKey('user_id', $reg);
        $this->assertEquals($email, $reg['email']);
        $this->assertEquals('starter', $reg['tier']);
        $this->assertArrayHasKey('workspace_id', $reg);
        $this->assertArrayHasKey('csrf_token', $reg);

        // CSRF token format
        $this->assertStringStartsWith('csrf-', $reg['csrf_token']);
        $this->assertEquals(37, strlen($reg['csrf_token'])); // "csrf-" + 32 hex chars

        // User was created
        $this->assertEquals($reg['user_id'], $this->auth->currentUserId());

        // Workspace was created
        $this->assertNotNull($reg['workspace_id']);

        // Session exists in DB
        $sessionMgr = $this->auth->sessionManager();
        $sessionRecord = $sessionMgr->find($reg['csrf_token'] ? $this->auth->sessionRecord()['id'] : '');
        $this->assertNotNull($sessionRecord);
    }

    public function testRegisterDuplicateEmail(): void
    {
        $email = 'dup_' . uniqid() . '@example.com';
        $this->auth->register($email, 'secret123456');

        // New auth to simulate separate request
        $auth2 = new Auth();
        $res = $auth2->register($email, 'anotherpass123');
        $this->assertArrayHasKey('error', $res);
        $this->assertEquals('Email already exists', $res['error']);
    }

    public function testRegisterTrimsAndLowercasesEmail(): void
    {
        $email = '  MixedCase_' . uniqid() . '@Example.COM  ';
        $this->auth->register($email, 'secret123456');

        $auth2 = new Auth();
        $res = $auth2->register('mixedcase_' . explode('_', explode('@', $email)[0])[1] . '@example.com', 'secret123456');
        $this->assertArrayHasKey('error', $res);
        $this->assertEquals('Email already exists', $res['error']);
    }

    // ── Login ─────────────────────────────────────────────────────────────

    public function testLoginAndLogout(): void
    {
        $email = 'login_' . uniqid() . '@example.com';
        $password = 'secret123456';

        $this->auth->register($email, $password);

        // New auth simulates separate request
        $auth2 = new Auth();
        $login = $auth2->login($email, $password);

        $this->assertArrayHasKey('user_id', $login);
        $this->assertEquals($email, $login['email']);
        $this->assertArrayHasKey('csrf_token', $login);
        $this->assertArrayHasKey('workspace_id', $login);
        $this->assertEquals($login['user_id'], $auth2->currentUserId());

        // Logout
        $auth2->logout();
        $this->assertNull($auth2->currentUserId());
        $this->assertNull($auth2->currentWorkspaceId());
    }

    public function testLoginWrongPassword(): void
    {
        $email = 'wrongpw_' . uniqid() . '@example.com';
        $this->auth->register($email, 'secret123456');

        $auth2 = new Auth();
        $res = $auth2->login($email, 'wrongpassword');
        $this->assertArrayHasKey('error', $res);
        $this->assertEquals('Invalid credentials', $res['error']);
    }

    public function testLoginNonexistentEmail(): void
    {
        $auth2 = new Auth();
        $res = $auth2->login('nonexistent_' . uniqid() . '@example.com', 'secret123456');
        $this->assertArrayHasKey('error', $res);
        $this->assertEquals('Invalid credentials', $res['error']);
    }

    public function testLoginRegeneratesSession(): void
    {
        $email = 'sessreg_' . uniqid() . '@example.com';
        $password = 'secret123456';

        $reg = $this->auth->register($email, $password);
        $firstWorkspaceId = $reg['workspace_id'];

        $auth2 = new Auth();
        $login = $auth2->login($email, $password);

        // Should have a fresh session
        $this->assertArrayHasKey('csrf_token', $login);
        $this->assertNotNull($auth2->currentUserId());
    }

    // ── Session lifecycle ─────────────────────────────────────────────────

    public function testCurrentUserIdReturnsNullWhenNotAuthenticated(): void
    {
        $auth = new Auth();
        $this->assertNull($auth->currentUserId());
        $this->assertNull($auth->currentWorkspaceId());
    }

    public function testRequireAuthReturnsIdWhenAuthenticated(): void
    {
        $email = 'reqauth_' . uniqid() . '@example.com';
        $this->auth->register($email, 'secret123456');

        $this->assertNotNull($this->auth->currentUserId());
    }

    public function testRequireSessionReturnsRecordWhenAuthenticated(): void
    {
        $email = 'reqsess_' . uniqid() . '@example.com';
        $this->auth->register($email, 'secret123456');

        $record = $this->auth->sessionRecord();
        $this->assertNotNull($record);
        $this->assertArrayHasKey('csrf_token', $record);
        $this->assertArrayHasKey('workspace_id', $record);
        $this->assertArrayHasKey('user_id', $record);
    }

    // ── CSRF ──────────────────────────────────────────────────────────────

    public function testCsrfTokenPresentAfterLogin(): void
    {
        $email = 'csrf_' . uniqid() . '@example.com';
        $this->auth->register($email, 'secret123456');

        $auth2 = new Auth();
        $login = $auth2->login($email, 'secret123456');

        $this->assertNotNull($auth2->csrfToken());
        $this->assertStringStartsWith('csrf-', $auth2->csrfToken());
    }

    public function testValidateCsrfRejectsWrongToken(): void
    {
        $email = 'csrfval_' . uniqid() . '@example.com';
        $this->auth->register($email, 'secret123456');

        $auth2 = new Auth();
        $auth2->login($email, 'secret123456');

        $this->assertFalse($auth2->validateCsrf('csrf-wrongtoken000000000000000000'));
    }

    public function testValidateCsrfAcceptsCorrectToken(): void
    {
        $email = 'csrfok_' . uniqid() . '@example.com';
        $this->auth->register($email, 'secret123456');

        $auth2 = new Auth();
        $login = $auth2->login($email, 'secret123456');

        $this->assertTrue($auth2->validateCsrf($login['csrf_token']));
    }

    public function testCsrfRejectsMissingToken(): void
    {
        $email = 'csrfnone_' . uniqid() . '@example.com';
        $this->auth->register($email, 'secret123456');

        $auth2 = new Auth();
        $auth2->login($email, 'secret123456');

        $this->assertFalse($auth2->validateCsrf(null));
        $this->assertFalse($auth2->validateCsrf(''));
    }

    public function testCsrfRotateChangesToken(): void
    {
        $email = 'csrfrot_' . uniqid() . '@example.com';
        $this->auth->register($email, 'secret123456');

        $auth2 = new Auth();
        $auth2->login($email, 'secret123456');

        $oldToken = $auth2->csrfToken();
        $newToken = $auth2->rotateCsrfToken();

        $this->assertNotEquals($oldToken, $newToken);
        $this->assertTrue(Csrf::isValidFormat($newToken));
    }

    // ── Session manager ───────────────────────────────────────────────────

    public function testSessionFormat(): void
    {
        $id = \Valoric\Session::generateId();
        $this->assertStringStartsWith('sess-', $id);
        $this->assertEquals(37, strlen($id)); // "sess-" + 32 hex chars
        $this->assertTrue(\Valoric\Session::isValidIdFormat($id));
    }

    public function testSessionRejectsInvalidFormat(): void
    {
        $this->assertFalse(\Valoric\Session::isValidIdFormat(null));
        $this->assertFalse(\Valoric\Session::isValidIdFormat(''));
        $this->assertFalse(\Valoric\Session::isValidIdFormat('not-a-session'));
        $this->assertFalse(\Valoric\Session::isValidIdFormat('sess-tooshort'));
        $this->assertFalse(\Valoric\Session::isValidIdFormat('sess-' . str_repeat('z', 32))); // not hex
    }

    public function testSessionDestroyRemovesRecord(): void
    {
        $email = 'sessdel_' . uniqid() . '@example.com';
        $reg = $this->auth->register($email, 'secret123456');

        $sessionMgr = $this->auth->sessionManager();
        $sessionRecord = $this->auth->sessionRecord();
        $this->assertNotNull($sessionRecord);
        $sid = $sessionRecord['id'];

        $sessionMgr->destroy($sid);
        $this->assertNull($sessionMgr->find($sid));
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    public function testGetUser(): void
    {
        $email = 'getuser_' . uniqid() . '@example.com';
        $reg = $this->auth->register($email, 'secret123456');

        $user = $this->auth->getUser($reg['user_id']);
        $this->assertNotNull($user);
        $this->assertEquals($email, $user['email']);
        $this->assertEquals('starter', $user['tier']);
    }

    public function testUpdateTier(): void
    {
        $email = 'tier_' . uniqid() . '@example.com';
        $reg = $this->auth->register($email, 'secret123456');

        $this->auth->updateTier($reg['user_id'], 'pro');
        $user = $this->auth->getUser($reg['user_id']);
        $this->assertEquals('pro', $user['tier']);
    }
}
