<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\Database;
use Valoric\Project;
use Valoric\Workspace;

final class ProjectWorkspaceTest extends TestCase
{
    private Project $project;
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
        $db->exec('CREATE TABLE IF NOT EXISTS projects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            workspace_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            params_json TEXT NOT NULL DEFAULT "{}",
            html TEXT NOT NULL DEFAULT "",
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )');
        $db->exec('DELETE FROM projects');
        $db->exec('DELETE FROM workspaces');
        $db->exec('DELETE FROM users');

        $this->project = new Project();
        $this->workspace = new Workspace();
    }

    private function setupUserWithWorkspace(string $email, string $tier = 'starter'): array
    {
        $db = Database::connection();
        $stmt = $db->prepare('INSERT INTO users (email, password_hash, tier) VALUES (?, ?, ?)');
        $stmt->execute([$email, 'x', $tier]);
        $userId = (int) $db->lastInsertId();
        $ws = $this->workspace->create($userId);
        return ['user_id' => $userId, 'workspace_id' => $ws['id']];
    }

    public function testCreateProjectInWorkspace(): void
    {
        $ctx = $this->setupUserWithWorkspace('create_' . uniqid() . '@test.com');
        $result = $this->project->create($ctx['workspace_id'], 'My Site', ['palette' => 'ocean']);

        $this->assertArrayHasKey('id', $result);
        $this->assertEquals($ctx['workspace_id'], $result['workspace_id']);
        $this->assertEquals('My Site', $result['name']);
    }

    public function testGetProjectOwned(): void
    {
        $ctx = $this->setupUserWithWorkspace('get_' . uniqid() . '@test.com');
        $created = $this->project->create($ctx['workspace_id'], 'Test', []);

        $fetched = $this->project->get($created['id'], $ctx['workspace_id']);
        $this->assertNotNull($fetched);
        $this->assertEquals('Test', $fetched['name']);
    }

    public function testGetCrossWorkspaceReturnsNull(): void
    {
        $owner = $this->setupUserWithWorkspace('owner_' . uniqid() . '@test.com');
        $intruder = $this->setupUserWithWorkspace('intruder_' . uniqid() . '@test.com');

        $created = $this->project->create($owner['workspace_id'], 'Secret Project', []);

        // Intruder's workspace ID returns null (NOT forbidden)
        $this->assertNull($this->project->get($created['id'], $intruder['workspace_id']));
    }

    public function testUpdateEnforcesWorkspaceOwnership(): void
    {
        $owner = $this->setupUserWithWorkspace('uowner_' . uniqid() . '@test.com');
        $intruder = $this->setupUserWithWorkspace('uintruder_' . uniqid() . '@test.com');

        $created = $this->project->create($owner['workspace_id'], 'Original', []);

        // Intruder cannot update
        $result = $this->project->update($created['id'], $intruder['workspace_id'], ['palette' => 'red'], '<html>');
        $this->assertFalse($result);

        // Owner can update
        $result = $this->project->update($created['id'], $owner['workspace_id'], ['palette' => 'blue'], '<html/>');
        $this->assertTrue($result);
    }

    public function testDeleteEnforcesWorkspaceOwnership(): void
    {
        $owner = $this->setupUserWithWorkspace('downer_' . uniqid() . '@test.com');
        $intruder = $this->setupUserWithWorkspace('dintruder_' . uniqid() . '@test.com');

        $created = $this->project->create($owner['workspace_id'], 'Victim', []);

        // Intruder cannot delete
        $this->assertFalse($this->project->delete($created['id'], $intruder['workspace_id']));

        // Owner can delete
        $this->assertTrue($this->project->delete($created['id'], $owner['workspace_id']));
    }

    public function testListForWorkspaceReturnsOnlyOwned(): void
    {
        $userA = $this->setupUserWithWorkspace('lista_' . uniqid() . '@test.com');
        $userB = $this->setupUserWithWorkspace('listb_' . uniqid() . '@test.com');

        $this->project->create($userA['workspace_id'], 'A1', []);
        $this->project->create($userA['workspace_id'], 'A2', []);
        $this->project->create($userB['workspace_id'], 'B1', []);

        $listA = $this->project->listForWorkspace($userA['workspace_id']);
        $listB = $this->project->listForWorkspace($userB['workspace_id']);

        $this->assertCount(2, $listA);
        $this->assertCount(1, $listB);

        foreach ($listA as $p) {
            $this->assertEquals($userA['workspace_id'], $p['workspace_id']);
        }
    }

    public function testCountInWorkspace(): void
    {
        $ctx = $this->setupUserWithWorkspace('count_' . uniqid() . '@test.com');

        $this->assertEquals(0, $this->project->countInWorkspace($ctx['workspace_id']));

        $this->project->create($ctx['workspace_id'], 'One', []);
        $this->assertEquals(1, $this->project->countInWorkspace($ctx['workspace_id']));

        $this->project->create($ctx['workspace_id'], 'Two', []);
        $this->assertEquals(2, $this->project->countInWorkspace($ctx['workspace_id']));
    }

    public function testCanCreateEnforcesTierLimit(): void
    {
        $ctx = $this->setupUserWithWorkspace('tier_' . uniqid() . '@test.com', 'starter');

        // Starter: limit 3
        $this->assertTrue($this->project->canCreateInWorkspace($ctx['user_id'], $ctx['workspace_id']));

        $this->project->create($ctx['workspace_id'], 'One', []);
        $this->project->create($ctx['workspace_id'], 'Two', []);
        $this->project->create($ctx['workspace_id'], 'Three', []);

        $this->assertFalse($this->project->canCreateInWorkspace($ctx['user_id'], $ctx['workspace_id']));
    }

    public function testProTierHigherLimit(): void
    {
        $ctx = $this->setupUserWithWorkspace('protier_' . uniqid() . '@test.com', 'pro');

        // Pro: limit 25
        for ($i = 0; $i < 25; $i++) {
            $this->project->create($ctx['workspace_id'], "Site {$i}", []);
        }

        $this->assertFalse($this->project->canCreateInWorkspace($ctx['user_id'], $ctx['workspace_id']));
        $this->assertEquals(25, $this->project->countInWorkspace($ctx['workspace_id']));
    }

    public function testBackwardCompatCreateWithUser(): void
    {
        $ctx = $this->setupUserWithWorkspace('compat_' . uniqid() . '@test.com');

        $result = $this->project->createWithUser($ctx['user_id'], 'Backward', []);
        $this->assertArrayHasKey('id', $result);

        $list = $this->project->listForUser($ctx['user_id']);
        $this->assertCount(1, $list);
        $this->assertEquals('Backward', $list[0]['name']);
    }

    public function testBackwardCompatGetWithUser(): void
    {
        $ctx = $this->setupUserWithWorkspace('compatg_' . uniqid() . '@test.com');
        $created = $this->project->create($ctx['workspace_id'], 'Test', []);

        $fetched = $this->project->getWithUser($created['id'], $ctx['user_id']);
        $this->assertNotNull($fetched);
        $this->assertEquals('Test', $fetched['name']);
    }

    public function testProjectNotFoundInList(): void
    {
        $ctx = $this->setupUserWithWorkspace('noproj_' . uniqid() . '@test.com');
        $this->assertCount(0, $this->project->listForWorkspace($ctx['workspace_id']));
    }
}
