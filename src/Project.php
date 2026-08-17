<?php

declare(strict_types=1);

namespace Valoric;

use PDO;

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

    public function canCreate(int $userId): bool
    {
        $stmt = $this->db->prepare('SELECT tier FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user) {
            return false;
        }
        $limit = self::TIER_LIMITS[$user['tier']] ?? 3;
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM projects WHERE user_id = ?');
        $stmt->execute([$userId]);
        return ((int) $stmt->fetchColumn()) < $limit;
    }

    public function create(int $userId, string $name, array $params): array
    {
        if (!$this->canCreate($userId)) {
            return ['error' => 'Site limit reached. Upgrade your plan.'];
        }
        $stmt = $this->db->prepare('INSERT INTO projects (user_id, name, params_json) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $name, json_encode($params)]);
        return ['id' => (int) $this->db->lastInsertId(), 'name' => $name];
    }

    public function update(int $projectId, int $userId, array $params, string $html): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE projects SET params_json = ?, html = ?, updated_at = datetime("now") WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([json_encode($params), $html, $projectId, $userId]);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $projectId, int $userId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM projects WHERE id = ? AND user_id = ?');
        $stmt->execute([$projectId, $userId]);
        return $stmt->rowCount() > 0;
    }

    public function get(int $projectId, int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM projects WHERE id = ? AND user_id = ?');
        $stmt->execute([$projectId, $userId]);
        $project = $stmt->fetch();
        if ($project) {
            $project['params'] = json_decode($project['params_json'], true);
        }
        return $project ?: null;
    }

    public function listForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, params_json, html, created_at, updated_at'
            . ' FROM projects WHERE user_id = ? ORDER BY updated_at DESC'
        );
        $stmt->execute([$userId]);
        $projects = $stmt->fetchAll();
        foreach ($projects as &$p) {
            $p['params'] = json_decode($p['params_json'], true);
        }
        return $projects;
    }
}
