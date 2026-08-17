<?php

declare(strict_types=1);

namespace Valoric;

use PDO;
use RuntimeException;

/**
 * Build — every export or publish action creates one build record.
 *
 * A build tracks the lifecycle of a project compilation: pending →
 * building → completed/failed. Builds are workspace-scoped for
 * cross-workspace isolation (404, never 403).
 */
class Build
{
    private PDO $db;

    private const ID_PREFIX = 'build-';
    private const ID_BYTES = 16; // 16 bytes → 32 hex chars

    /** Valid build types */
    public const TYPE_EXPORT = 'export';
    public const TYPE_PUBLISH = 'publish';

    /** Valid build statuses */
    public const STATUS_PENDING = 'pending';
    public const STATUS_BUILDING = 'building';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Generate a build ID: build-[hex]{32}
     */
    public static function generateId(): string
    {
        return self::ID_PREFIX . bin2hex(random_bytes(self::ID_BYTES));
    }

    /**
     * Create a new build record.
     *
     * @return string The build ID
     */
    public function create(
        string $buildId,
        int $workspaceId,
        int $projectId,
        int $triggeredBy,
        string $type
    ): string {
        if (!in_array($type, [self::TYPE_EXPORT, self::TYPE_PUBLISH], true)) {
            throw new RuntimeException("Invalid build type: {$type}");
        }

        $stmt = $this->db->prepare(
            'INSERT INTO builds (id, workspace_id, project_id, triggered_by, type, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $buildId,
            $workspaceId,
            $projectId,
            $triggeredBy,
            $type,
            self::STATUS_PENDING,
            time(),
        ]);

        return $buildId;
    }

    /**
     * Get a build by ID, scoped to workspace.
     * Returns null if not found or not in workspace.
     */
    public function get(string $buildId, int $workspaceId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM builds WHERE id = ? AND workspace_id = ?'
        );
        $stmt->execute([$buildId, $workspaceId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Get a build by ID (unscoped — for internal pipeline use).
     */
    public function getById(string $buildId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM builds WHERE id = ?');
        $stmt->execute([$buildId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Update build status and optional fields.
     */
    public function updateStatus(
        string $buildId,
        string $status,
        ?string $storageKey = null,
        ?string $errorMessage = null
    ): bool {
        if (
            !in_array($status, [
                self::STATUS_PENDING,
                self::STATUS_BUILDING,
                self::STATUS_COMPLETED,
                self::STATUS_FAILED,
            ], true)
        ) {
            throw new RuntimeException("Invalid build status: {$status}");
        }

        $completedAt = ($status === self::STATUS_COMPLETED || $status === self::STATUS_FAILED)
            ? time()
            : null;

        $stmt = $this->db->prepare(
            'UPDATE builds
             SET status = ?, storage_key = ?, error_message = ?, completed_at = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $status,
            $storageKey,
            $errorMessage,
            $completedAt,
            $buildId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Mark a build as building.
     */
    public function markBuilding(string $buildId): bool
    {
        return $this->updateStatus($buildId, self::STATUS_BUILDING);
    }

    /**
     * Mark a build as completed with storage key.
     */
    public function markCompleted(string $buildId, string $storageKey): bool
    {
        return $this->updateStatus($buildId, self::STATUS_COMPLETED, $storageKey);
    }

    /**
     * Mark a build as failed with error message.
     */
    public function markFailed(string $buildId, string $errorMessage): bool
    {
        return $this->updateStatus($buildId, self::STATUS_FAILED, null, $errorMessage);
    }

    /**
     * List all builds for a project, scoped to workspace.
     */
    public function listForProject(int $projectId, int $workspaceId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, workspace_id, project_id, triggered_by, type, status,
                    storage_key, error_message, created_at, completed_at
             FROM builds
             WHERE project_id = ? AND workspace_id = ?
             ORDER BY created_at DESC'
        );
        $stmt->execute([$projectId, $workspaceId]);
        return $stmt->fetchAll();
    }

    /**
     * Delete builds older than the given timestamp.
     * Used by background cleanup jobs.
     *
     * @return int Number of rows deleted
     */
    public function deleteOlderThan(int $timestamp, string $type): int
    {
        $stmt = $this->db->prepare(
            'DELETE FROM builds WHERE created_at < ? AND type = ?'
        );
        $stmt->execute([$timestamp, $type]);
        return $stmt->rowCount();
    }
}
