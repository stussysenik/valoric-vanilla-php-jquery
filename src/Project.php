<?php

declare(strict_types=1);

namespace Valoric;

use PDO;

/**
 * Project — owned by a workspace, never a user directly.
 *
 * Cross-workspace access returns NOT_FOUND (404), never FORBIDDEN (403),
 * so attackers cannot distinguish "exists but not yours" from "doesn't exist".
 */
class Project
{
    private PDO $db;

    private const TIER_LIMITS = [
        'starter' => 3,
        'pro' => 25,
        'agency' => PHP_INT_MAX,
    ];

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Count projects in a workspace.
     */
    public function countInWorkspace(int $workspaceId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM projects WHERE workspace_id = ?');
        $stmt->execute([$workspaceId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Get user tier.
     */
    public function getUserTier(int $userId): string
    {
        $stmt = $this->db->prepare('SELECT tier FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $tier = $stmt->fetchColumn();
        return is_string($tier) ? $tier : 'starter';
    }

    /**
     * Check whether a workspace can create more projects (tier limit).
     */
    public function canCreate(int $userId): bool
    {
        $tier = $this->getUserTier($userId);
        $limit = self::TIER_LIMITS[$tier] ?? 3;
        $workspace = new Workspace();
        $ws = $workspace->getDefaultForUser($userId);
        if ($ws === null) {
            return true; // no workspace yet, will create one
        }
        return $this->countInWorkspace((int) $ws['id']) < $limit;
    }

    /**
     * Check whether a workspace can publish more sites (tier limit).
     */
    public function canPublish(int $userId, int $workspaceId): bool
    {
        $tier = $this->getUserTier($userId);
        $limit = self::TIER_LIMITS[$tier] ?? 3;
        $site = new Site();
        return $site->countActiveInWorkspace($workspaceId) < $limit;
    }

    /**
     * Create a new project in the given workspace.
     */
    public function create(int $workspaceId, string $name, array $params): array
    {
        $stmt = $this->db->prepare(
            'INSERT INTO projects (workspace_id, name, params_json) VALUES (?, ?, ?)'
        );
        $stmt->execute([$workspaceId, $name, json_encode($params)]);
        return [
            'id' => (int) $this->db->lastInsertId(),
            'workspace_id' => $workspaceId,
            'name' => $name,
        ];
    }

    /**
     * Update a project. Ownership enforced by workspace_id.
     */
    public function update(int $projectId, int $workspaceId, array $params, string $html): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE projects SET params_json = ?, html = ?, updated_at = datetime("now")
             WHERE id = ? AND workspace_id = ?'
        );
        $stmt->execute([json_encode($params), $html, $projectId, $workspaceId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Delete a project. Ownership enforced by workspace_id.
     */
    public function delete(int $projectId, int $workspaceId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM projects WHERE id = ? AND workspace_id = ?');
        $stmt->execute([$projectId, $workspaceId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Get a project by ID, scoped to workspace.
     * Returns null if not found or not owned.
     */
    public function get(int $projectId, int $workspaceId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM projects WHERE id = ? AND workspace_id = ?');
        $stmt->execute([$projectId, $workspaceId]);
        $project = $stmt->fetch();
        if ($project) {
            $project['params'] = json_decode($project['params_json'], true);
        }
        return $project ?: null;
    }

    /**
     * List all projects for a workspace.
     */
    public function listForWorkspace(int $workspaceId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, workspace_id, name, params_json, html, created_at, updated_at'
            . ' FROM projects WHERE workspace_id = ? ORDER BY updated_at DESC'
        );
        $stmt->execute([$workspaceId]);
        $projects = $stmt->fetchAll();
        foreach ($projects as &$p) {
            $p['params'] = json_decode($p['params_json'], true);
        }
        return $projects;
    }

    /**
     * Backward-compat: create with user_id (resolves workspace).
     * @deprecated Use create(workspaceId, name, params) instead.
     */
    public function createWithUser(int $userId, string $name, array $params): array
    {
        $workspace = new Workspace();
        $ws = $workspace->getDefaultForUser($userId);
        if ($ws === null) {
            return ['error' => 'No workspace found for user'];
        }
        if (!$this->canCreate($userId)) {
            return ['error' => 'Site limit reached. Upgrade your plan.'];
        }
        return $this->create((int) $ws['id'], $name, $params);
    }

    /**
     * Backward-compat: get with user_id (resolves workspace).
     * @deprecated Use get(projectId, workspaceId) instead.
     */
    public function getWithUser(int $projectId, int $userId): ?array
    {
        $workspace = new Workspace();
        $ws = $workspace->getDefaultForUser($userId);
        if ($ws === null) {
            return null;
        }
        return $this->get($projectId, (int) $ws['id']);
    }

    /**
     * Backward-compat: list with user_id (resolves workspace).
     * @deprecated Use listForWorkspace(workspaceId) instead.
     */
    public function listForUser(int $userId): array
    {
        $workspace = new Workspace();
        $ws = $workspace->getDefaultForUser($userId);
        if ($ws === null) {
            return [];
        }
        return $this->listForWorkspace((int) $ws['id']);
    }

    /**
     * Backward-compat: update with user_id (resolves workspace).
     * @deprecated Use update(projectId, workspaceId, params, html) instead.
     */
    public function updateWithUser(int $projectId, int $userId, array $params, string $html): bool
    {
        $workspace = new Workspace();
        $ws = $workspace->getDefaultForUser($userId);
        if ($ws === null) {
            return false;
        }
        return $this->update($projectId, (int) $ws['id'], $params, $html);
    }

    /**
     * Backward-compat: delete with user_id (resolves workspace).
     * @deprecated Use delete(projectId, workspaceId) instead.
     */
    public function deleteWithUser(int $projectId, int $userId): bool
    {
        $workspace = new Workspace();
        $ws = $workspace->getDefaultForUser($userId);
        if ($ws === null) {
            return false;
        }
        return $this->delete($projectId, (int) $ws['id']);
    }

    /**
     * Backward-compat: canCreate by workspace.
     */
    public function canCreateInWorkspace(int $userId, int $workspaceId): bool
    {
        $stmt = $this->db->prepare('SELECT tier FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user) {
            return false;
        }
        $limit = self::TIER_LIMITS[$user['tier']] ?? 3;
        return $this->countInWorkspace($workspaceId) < $limit;
    }
}
