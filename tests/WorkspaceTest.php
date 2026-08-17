<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\Database;
use Valoric\Workspace;

final class WorkspaceTest extends TestCase
{
    private Workspace $workspace;

    protected function setUp(): void
    {
        $db = Database::connection();
        $db->exec('CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL,
            tier TEXT DEFAULT "starter"
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS workspaces (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            owner_id INTEGER NOT NULL,
            name TEXT NOT NULL DEFAULT "Default",
            created_at INTEGER NOT NULL
        )');
        $db->exec('DELETE FROM workspaces');
        $db->exec('DELETE FROM users');

        // Create a test user
        $db->exec("INSERT INTO users (email, password_hash) VALUES ('owner@test.com', 'x')");
        $db->exec("INSERT INTO users (email, password_hash) VALUES ('other@test.com', 'x')");

        $this->workspace = new Workspace();
    }

    private function createUser(string $email): int
    {
        $db = Database::connection();
        $stmt = $db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
        $stmt->execute([$email, 'x']);
        return (int) $db->lastInsertId();
    }

    public function testCreate(): void
    {
        $userId = $this->createUser('create_' . uniqid() . '@test.com');
        $ws = $this->workspace->create($userId);

        $this->assertArrayHasKey('id', $ws);
        $this->assertArrayHasKey('owner_id', $ws);
        $this->assertArrayHasKey('name', $ws);
        $this->assertEquals($userId, $ws['owner_id']);
        $this->assertEquals('Default', $ws['name']);
    }

    public function testCreateWithCustomName(): void
    {
        $userId = $this->createUser('named_' . uniqid() . '@test.com');
        $ws = $this->workspace->create($userId, 'My Studio');

        $this->assertEquals('My Studio', $ws['name']);
    }

    public function testGetOwned(): void
    {
        $userId = $this->createUser('get_' . uniqid() . '@test.com');
        $created = $this->workspace->create($userId);

        $fetched = $this->workspace->get($created['id'], $userId);
        $this->assertNotNull($fetched);
        $this->assertEquals($created['id'], $fetched['id']);
        $this->assertEquals($userId, $fetched['owner_id']);
    }

    public function testGetCrossWorkspaceReturnsNull(): void
    {
        $ownerId = $this->createUser('owner_' . uniqid() . '@test.com');
        $otherId = $this->createUser('intruder_' . uniqid() . '@test.com');

        $ws = $this->workspace->create($ownerId);

        // Other user cannot see the workspace
        $this->assertNull($this->workspace->get($ws['id'], $otherId));
    }

    public function testGetNonExistentReturnsNull(): void
    {
        $userId = $this->createUser('nonexist_' . uniqid() . '@test.com');
        $this->assertNull($this->workspace->get(99999, $userId));
    }

    public function testGetDefaultForUser(): void
    {
        $userId = $this->createUser('default_' . uniqid() . '@test.com');
        $ws = $this->workspace->create($userId);

        $default = $this->workspace->getDefaultForUser($userId);
        $this->assertNotNull($default);
        $this->assertEquals($ws['id'], $default['id']);
    }

    public function testGetDefaultForUserReturnsNullWhenNone(): void
    {
        $userId = $this->createUser('nows_' . uniqid() . '@test.com');
        $this->assertNull($this->workspace->getDefaultForUser($userId));
    }

    public function testFindIdByOwner(): void
    {
        $userId = $this->createUser('findid_' . uniqid() . '@test.com');
        $ws = $this->workspace->create($userId);

        $id = $this->workspace->findIdByOwner($userId);
        $this->assertEquals($ws['id'], $id);
    }

    public function testListForUser(): void
    {
        $userId = $this->createUser('list_' . uniqid() . '@test.com');
        $this->workspace->create($userId, 'First');
        $this->workspace->create($userId, 'Second');

        $list = $this->workspace->listForUser($userId);
        $this->assertCount(2, $list);
    }

    public function testListForUserDoesNotLeakOthers(): void
    {
        $userA = $this->createUser('lista_' . uniqid() . '@test.com');
        $userB = $this->createUser('listb_' . uniqid() . '@test.com');

        $this->workspace->create($userA);
        $this->workspace->create($userA);
        $this->workspace->create($userB);

        $listA = $this->workspace->listForUser($userA);
        $listB = $this->workspace->listForUser($userB);

        $this->assertCount(2, $listA);
        $this->assertCount(1, $listB);
    }

    public function testOwns(): void
    {
        $ownerId = $this->createUser('owns_' . uniqid() . '@test.com');
        $otherId = $this->createUser('notowns_' . uniqid() . '@test.com');

        $ws = $this->workspace->create($ownerId);

        $this->assertTrue($this->workspace->owns($ws['id'], $ownerId));
        $this->assertFalse($this->workspace->owns($ws['id'], $otherId));
    }

    public function testExists(): void
    {
        $userId = $this->createUser('exists_' . uniqid() . '@test.com');
        $ws = $this->workspace->create($userId);

        $this->assertTrue($this->workspace->exists($ws['id']));
        $this->assertFalse($this->workspace->exists(99999));
    }

    public function testMultipleWorkspacesOrdered(): void
    {
        $userId = $this->createUser('multi_' . uniqid() . '@test.com');
        $this->workspace->create($userId, 'Alpha');
        $this->workspace->create($userId, 'Beta');
        $this->workspace->create($userId, 'Gamma');

        $list = $this->workspace->listForUser($userId);
        $this->assertCount(3, $list);
        $this->assertEquals('Alpha', $list[0]['name']);
        $this->assertEquals('Beta', $list[1]['name']);
        $this->assertEquals('Gamma', $list[2]['name']);
    }
}
