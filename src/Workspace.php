<?php

declare(strict_types=1);

namespace Valoric;

use PDO;

/**
 * Workspace model — cross-workspace isolation boundary.
 *
 * Every user owns one or more workspaces. All projects and resources
 * are scoped to a workspace, never to a user directly. This prevents
 * cross-workspace data leaks even when user IDs are guessable.
 */
class Workspace
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Create a workspace for a user.
     */
    public function create(int $userId, string $name = 'Default'): array
    {
        $stmt = $this->db->prepare(
            'INSERT INTO workspaces (owner_id, name, created_at) VALUES (?, ?, ?)'
        );
        $stmt->execute([$userId, $name, time()]);

        return [
            'id' => (int) $this->db->lastInsertId(),
            'owner_id' => $userId,
            'name' => $name,
        ];
    }

    /**
     * Get a workspace by ID, scoped to the owner.
     * Returns null if not found or not owned.
     */
    public function get(int $workspaceId, int $ownerId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM workspaces WHERE id = ? AND owner_id = ?');
        $stmt->execute([$workspaceId, $ownerId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Get the default (first) workspace for a user.
     */
    public function getDefaultForUser(int $ownerId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM workspaces WHERE owner_id = ? ORDER BY id ASC LIMIT 1');
        $stmt->execute([$ownerId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Find a workspace by owner — returns the workspace ID or null.
     */
    public function findIdByOwner(int $ownerId): ?int
    {
        $stmt = $this->db->prepare('SELECT id FROM workspaces WHERE owner_id = ? ORDER BY id ASC LIMIT 1');
        $stmt->execute([$ownerId]);
        $row = $stmt->fetch();
        return $row ? (int) $row['id'] : null;
    }

    /**
     * List all workspaces for a user.
     */
    public function listForUser(int $ownerId): array
    {
        $stmt = $this->db->prepare('SELECT id, owner_id, name, created_at FROM workspaces WHERE owner_id = ? ORDER BY id ASC');
        $stmt->execute([$ownerId]);
        return $stmt->fetchAll();
    }

    /**
     * Verify ownership — returns true if the user owns the workspace.
     */
    public function owns(int $workspaceId, int $ownerId): bool
    {
        return $this->get($workspaceId, $ownerId) !== null;
    }

    /**
     * Verify that a workspace exists (regardless of owner).
     */
    public function exists(int $workspaceId): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM workspaces WHERE id = ?');
        $stmt->execute([$workspaceId]);
        return (bool) $stmt->fetch();
    }
}
