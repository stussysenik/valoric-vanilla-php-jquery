<?php

declare(strict_types=1);

namespace Valoric;

use PDO;
use RuntimeException;

/**
 * SiteVersion — immutable snapshots of a published site.
 *
 * Every publish or rollback creates a new site_version. Versions are
 * never modified or deleted individually — they are only purged when
 * the parent site is deleted and past its retention period.
 */
class SiteVersion
{
    private PDO $db;

    private const ID_PREFIX = 'sv-';
    private const ID_BYTES = 16;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Generate a site version ID: sv-[hex]{32}
     */
    public static function generateId(): string
    {
        return self::ID_PREFIX . bin2hex(random_bytes(self::ID_BYTES));
    }

    /**
     * Create a new site version.
     *
     * @param string $id         Version ID (sv-...)
     * @param string $siteId     Parent site ID
     * @param int    $version    Version number (1, 2, 3...)
     * @param string $buildId    Associated build ID
     * @param string $storageKey Object store key for this version's files
     * @param array  $manifest   Manifest data (files list, entry point)
     * @param int    $publishedBy User ID who triggered this version
     */
    public function create(
        string $id,
        string $siteId,
        int $version,
        string $buildId,
        string $storageKey,
        array $manifest,
        int $publishedBy
    ): string {
        $stmt = $this->db->prepare(
            'INSERT INTO site_versions
                (id, site_id, version, build_id, storage_key, manifest, published_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $id,
            $siteId,
            $version,
            $buildId,
            $storageKey,
            json_encode($manifest),
            $publishedBy,
            time(),
        ]);

        return $id;
    }

    /**
     * Get a specific version by site ID and version number.
     */
    public function get(string $siteId, int $version): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM site_versions WHERE site_id = ? AND version = ?'
        );
        $stmt->execute([$siteId, $version]);
        $row = $stmt->fetch();
        if ($row) {
            $row['manifest'] = json_decode($row['manifest'], true);
        }
        return $row ?: null;
    }

    /**
     * Get a version by its ID (sv-...).
     */
    public function getById(string $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM site_versions WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $row['manifest'] = json_decode($row['manifest'], true);
        }
        return $row ?: null;
    }

    /**
     * Get the latest version for a site.
     */
    public function getLatest(string $siteId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM site_versions WHERE site_id = ? ORDER BY version DESC LIMIT 1'
        );
        $stmt->execute([$siteId]);
        $row = $stmt->fetch();
        if ($row) {
            $row['manifest'] = json_decode($row['manifest'], true);
        }
        return $row ?: null;
    }

    /**
     * List all versions for a site, newest first.
     */
    public function listForSite(string $siteId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, site_id, version, build_id, storage_key, manifest,
                    published_by, created_at
             FROM site_versions
             WHERE site_id = ?
             ORDER BY version DESC'
        );
        $stmt->execute([$siteId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['manifest'] = json_decode($row['manifest'], true);
        }
        return $rows;
    }

    /**
     * Get the maximum version number for a site.
     * Returns 0 if no versions exist.
     */
    public function getMaxVersion(string $siteId): int
    {
        $stmt = $this->db->prepare(
            'SELECT MAX(version) FROM site_versions WHERE site_id = ?'
        );
        $stmt->execute([$siteId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Copy an existing version's content to create a new version (rollback).
     *
     * @return string The new version ID
     */
    public function copy(
        string $newId,
        string $siteId,
        int $newVersion,
        array $sourceVersion,
        int $publishedBy
    ): string {
        $manifest = $sourceVersion['manifest'];
        if (is_string($manifest)) {
            $manifest = json_decode($manifest, true) ?? [];
        }

        return $this->create(
            $newId,
            $siteId,
            $newVersion,
            $sourceVersion['build_id'],
            $sourceVersion['storage_key'],
            $manifest,
            $publishedBy
        );
    }

    /**
     * Delete all versions for a site (used by background cleanup).
     *
     * @return int Number of versions deleted
     */
    public function deleteForSite(string $siteId): int
    {
        $stmt = $this->db->prepare('DELETE FROM site_versions WHERE site_id = ?');
        $stmt->execute([$siteId]);
        return $stmt->rowCount();
    }
}
