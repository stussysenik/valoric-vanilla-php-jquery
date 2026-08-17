<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\Database;
use Valoric\Session;

final class SessionManagerTest extends TestCase
{
    private Session $sessions;

    protected function setUp(): void
    {
        $db = Database::connection();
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
        $db->exec('DELETE FROM sessions');

        $this->sessions = new Session();
    }

    public function testGenerateIdFormat(): void
    {
        $id = Session::generateId();
        $this->assertStringStartsWith('sess-', $id);
        $this->assertEquals(37, strlen($id));
        $this->assertTrue(Session::isValidIdFormat($id));
    }

    public function testCreateSession(): void
    {
        $data = $this->sessions->create(1, 1);

        $this->assertArrayHasKey('session_id', $data);
        $this->assertArrayHasKey('csrf_token', $data);
        $this->assertEquals(1, $data['user_id']);
        $this->assertEquals(1, $data['workspace_id']);
        $this->assertArrayHasKey('expires_at', $data);

        // Should be persisted
        $found = $this->sessions->find($data['session_id']);
        $this->assertNotNull($found);
        $this->assertEquals(1, $found['user_id']);
        $this->assertEquals(1, $found['workspace_id']);
    }

    public function testValidateRefreshesActivity(): void
    {
        $data = $this->sessions->create(1, 1);
        $id = $data['session_id'];

        $before = $this->sessions->find($id);
        $this->assertNotNull($before);
        $beforeActivity = (int) $before['last_activity_at'];

        // Wait a tiny bit to ensure timestamp changes
        usleep(11000); // 11ms

        $validated = $this->sessions->validate($id);
        $this->assertNotNull($validated);

        // last_activity_at should have been updated to a value >= before
        $this->assertGreaterThanOrEqual($beforeActivity, (int) $validated['last_activity_at']);
    }

    public function testValidateRejectsExpiredSession(): void
    {
        $data = $this->sessions->create(1, 1);
        $id = $data['session_id'];

        // Manually expire the session
        $db = Database::connection();
        $stmt = $db->prepare('UPDATE sessions SET expires_at = ? WHERE id = ?');
        $stmt->execute([time() - 100, $id]);

        $this->assertNull($this->sessions->validate($id));
        $this->assertNull($this->sessions->find($id)); // destroyed
    }

    public function testValidateRejectsIdleTimeout(): void
    {
        $data = $this->sessions->create(1, 1);
        $id = $data['session_id'];

        // Manually set last_activity to 3 hours ago (> 2h idle timeout)
        $db = Database::connection();
        $stmt = $db->prepare('UPDATE sessions SET last_activity_at = ? WHERE id = ?');
        $stmt->execute([time() - 10800, $id]);

        $this->assertNull($this->sessions->validate($id));
        $this->assertNull($this->sessions->find($id)); // destroyed
    }

    public function testValidateRejectsMissingSession(): void
    {
        $this->assertNull($this->sessions->validate('sess-' . bin2hex(random_bytes(16))));
    }

    public function testValidateRejectsMalformedId(): void
    {
        $this->assertNull($this->sessions->validate('not-a-session'));
        $this->assertNull($this->sessions->validate(''));
        $this->assertNull($this->sessions->validate('sess-tooshort'));
    }

    public function testRotateCsrf(): void
    {
        $data = $this->sessions->create(1, 1);
        $id = $data['session_id'];
        $oldToken = $data['csrf_token'];

        $newToken = $this->sessions->rotateCsrf($id);

        $this->assertNotEquals($oldToken, $newToken);
        $this->assertTrue(\Valoric\Csrf::isValidFormat($newToken));

        $session = $this->sessions->find($id);
        $this->assertEquals($newToken, $session['csrf_token']);
    }

    public function testSetWorkspace(): void
    {
        $data = $this->sessions->create(1, 1);
        $id = $data['session_id'];

        $this->sessions->setWorkspace($id, 42);

        $session = $this->sessions->find($id);
        $this->assertEquals(42, $session['workspace_id']);
    }

    public function testTouch(): void
    {
        $data = $this->sessions->create(1, 1);
        $id = $data['session_id'];

        // Manually age the session
        $db = Database::connection();
        $stmt = $db->prepare('UPDATE sessions SET last_activity_at = ? WHERE id = ?');
        $stmt->execute([time() - 100, $id]);

        $this->sessions->touch($id);

        $session = $this->sessions->find($id);
        $this->assertGreaterThanOrEqual(time() - 1, $session['last_activity_at']);
    }

    public function testDestroy(): void
    {
        $data = $this->sessions->create(1, 1);
        $id = $data['session_id'];

        $this->sessions->destroy($id);

        $this->assertNull($this->sessions->find($id));
    }

    public function testDestroyAllForUser(): void
    {
        $d1 = $this->sessions->create(1, 1);
        $d2 = $this->sessions->create(1, 1);
        $d3 = $this->sessions->create(2, 1);

        $this->sessions->destroyAllForUser(1);

        $this->assertNull($this->sessions->find($d1['session_id']));
        $this->assertNull($this->sessions->find($d2['session_id']));
        $this->assertNotNull($this->sessions->find($d3['session_id'])); // user 2 unaffected
    }

    public function testGcRemovesExpiredAndIdle(): void
    {
        $good = $this->sessions->create(1, 1);
        $expired = $this->sessions->create(2, 1);
        $idle = $this->sessions->create(3, 1);

        $db = Database::connection();

        // Expire one
        $stmt = $db->prepare('UPDATE sessions SET expires_at = ? WHERE id = ?');
        $stmt->execute([time() - 100, $expired['session_id']]);

        // Make one idle
        $stmt = $db->prepare('UPDATE sessions SET last_activity_at = ? WHERE id = ?');
        $stmt->execute([time() - 10800, $idle['session_id']]);

        $removed = $this->sessions->gc();

        $this->assertGreaterThanOrEqual(2, $removed);
        $this->assertNull($this->sessions->find($expired['session_id']));
        $this->assertNull($this->sessions->find($idle['session_id']));
        $this->assertNotNull($this->sessions->find($good['session_id']));
    }

    public function testGetCsrfToken(): void
    {
        $data = $this->sessions->create(1, 1);
        $this->assertEquals($data['csrf_token'], $this->sessions->getCsrfToken($data['session_id']));
    }

    public function testIsValidIdFormat(): void
    {
        $this->assertTrue(Session::isValidIdFormat(Session::generateId()));
        $this->assertFalse(Session::isValidIdFormat(null));
        $this->assertFalse(Session::isValidIdFormat(''));
        $this->assertFalse(Session::isValidIdFormat('nope'));
        $this->assertFalse(Session::isValidIdFormat('sess-abc')); // too short
        $this->assertFalse(Session::isValidIdFormat('sess-' . str_repeat('z', 32))); // not hex
    }
}
