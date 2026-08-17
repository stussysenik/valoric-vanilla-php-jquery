<?php

declare(strict_types=1);

namespace Valoric;

use PDO;
use RuntimeException;

/**
 * Site — a published site. One active site per project at a time.
 *
 * Sites are workspace-scoped. Subdomains are globally unique.
 * Custom domains are verified via TXT record before use.
 */
class Site
{
    private PDO $db;

    private const ID_PREFIX = 'site-';
    private const ID_BYTES = 16;

    /** Verification statuses */
    public const DOMAIN_UNVERIFIED = 0;
    public const DOMAIN_VERIFIED = 1;
    public const DOMAIN_FAILED = 2;

    /** Site statuses */
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_DELETED = 'deleted';

    /** Subdomain validation: RFC 1123 label */
    private const SUBDOMAIN_REGEX = '/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$/';

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Generate a site ID: site-[hex]{32}
     */
    public static function generateId(): string
    {
        return self::ID_PREFIX . bin2hex(random_bytes(self::ID_BYTES));
    }

    /**
     * Validate a subdomain against RFC 1123 label rules.
     */
    public static function isValidSubdomain(string $subdomain): bool
    {
        if (strlen($subdomain) < 1 || strlen($subdomain) > 63) {
            return false;
        }
        return (bool) preg_match(self::SUBDOMAIN_REGEX, $subdomain);
    }

    /**
     * Generate a unique subdomain from a slug.
     *
     * If the base slug is already taken, appends a random short suffix.
     */
    public function allocateSubdomain(string $slug): string
    {
        // Normalize: lowercase first, then replace non-alphanumeric with hyphens
        $base = strtolower($slug);
        $base = preg_replace('/[^a-z0-9-]/', '-', $base);
        $base = trim($base, '-');

        if ($base === '') {
            $base = 'site';
        }

        // Truncate to leave room for suffix
        if (strlen($base) > 55) {
            $base = substr($base, 0, 55);
        }

        if (!$this->isSubdomainTaken($base)) {
            return $base;
        }

        // Append random suffix
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $suffix = bin2hex(random_bytes(2)); // 4 hex chars
            $candidate = $base . '-' . $suffix;
            if (!$this->isSubdomainTaken($candidate)) {
                return $candidate;
            }
        }

        throw new RuntimeException('Unable to allocate unique subdomain after 10 attempts');
    }

    /**
     * Check if a subdomain is already claimed by an active site.
     */
    public function isSubdomainTaken(string $subdomain): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM sites WHERE subdomain = ? AND status = ?'
        );
        $stmt->execute([$subdomain, self::STATUS_ACTIVE]);
        return (bool) $stmt->fetch();
    }

    /**
     * Check if a custom domain is already verified by another site.
     */
    public function isDomainTaken(string $domain, ?string $excludeSiteId = null): bool
    {
        if ($excludeSiteId !== null) {
            $stmt = $this->db->prepare(
                'SELECT id FROM sites
                 WHERE custom_domain = ? AND custom_domain_verified = ? AND id != ?'
            );
            $stmt->execute([$domain, self::DOMAIN_VERIFIED, $excludeSiteId]);
        } else {
            $stmt = $this->db->prepare(
                'SELECT id FROM sites WHERE custom_domain = ? AND custom_domain_verified = ?'
            );
            $stmt->execute([$domain, self::DOMAIN_VERIFIED]);
        }
        return (bool) $stmt->fetch();
    }

    /**
     * Create a new site.
     *
     * @return array{siteId: string, subdomain: string}
     */
    public function create(
        string $siteId,
        int $workspaceId,
        int $projectId,
        string $subdomain,
        int $publishedBy
    ): array {
        if (!self::isValidSubdomain($subdomain)) {
            throw new RuntimeException("Invalid subdomain: {$subdomain}");
        }

        if ($this->isSubdomainTaken($subdomain)) {
            throw new RuntimeException("Subdomain already taken: {$subdomain}");
        }

        // Check if project already has an active site
        $stmt = $this->db->prepare(
            'SELECT id FROM sites WHERE project_id = ? AND workspace_id = ? AND status = ?'
        );
        $stmt->execute([$projectId, $workspaceId, self::STATUS_ACTIVE]);
        if ($stmt->fetch()) {
            throw new RuntimeException('Project already has an active site');
        }

        $now = time();
        $stmt = $this->db->prepare(
            'INSERT INTO sites (id, workspace_id, project_id, subdomain, published_by, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $siteId,
            $workspaceId,
            $projectId,
            $subdomain,
            $publishedBy,
            self::STATUS_ACTIVE,
            $now,
            $now,
        ]);

        return ['siteId' => $siteId, 'subdomain' => $subdomain];
    }

    /**
     * Get a site by ID, scoped to workspace.
     * Returns null if not found or not in workspace.
     */
    public function get(string $siteId, int $workspaceId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM sites WHERE id = ? AND workspace_id = ?'
        );
        $stmt->execute([$siteId, $workspaceId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Get a site by ID (unscoped — for routing).
     */
    public function getById(string $siteId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM sites WHERE id = ?');
        $stmt->execute([$siteId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Get a site by subdomain.
     */
    public function getBySubdomain(string $subdomain): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM sites WHERE subdomain = ?'
        );
        $stmt->execute([$subdomain]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Get a site by custom domain.
     */
    public function getByCustomDomain(string $domain): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM sites WHERE custom_domain = ?'
        );
        $stmt->execute([$domain]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Get the active site for a project, scoped to workspace.
     */
    public function getByProject(int $projectId, int $workspaceId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM sites
             WHERE project_id = ? AND workspace_id = ? AND status = ?'
        );
        $stmt->execute([$projectId, $workspaceId, self::STATUS_ACTIVE]);
        return $stmt->fetch() ?: null;
    }

    /**
     * List all sites in a workspace.
     */
    public function listForWorkspace(int $workspaceId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, workspace_id, project_id, subdomain, custom_domain,
                    custom_domain_verified, current_version, published_by, status,
                    created_at, updated_at
             FROM sites
             WHERE workspace_id = ?
             ORDER BY created_at DESC'
        );
        $stmt->execute([$workspaceId]);
        return $stmt->fetchAll();
    }

    /**
     * Increment the current version counter.
     */
    public function incrementVersion(string $siteId): int
    {
        $stmt = $this->db->prepare(
            'UPDATE sites SET current_version = current_version + 1, updated_at = ? WHERE id = ?'
        );
        $stmt->execute([time(), $siteId]);

        $stmt = $this->db->prepare('SELECT current_version FROM sites WHERE id = ?');
        $stmt->execute([$siteId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Add a custom domain to a site (unverified).
     */
    public function addCustomDomain(string $siteId, string $domain): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE sites SET custom_domain = ?, custom_domain_verified = 0, updated_at = ? WHERE id = ?'
        );
        $stmt->execute([$domain, time(), $siteId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Remove a custom domain from a site.
     */
    public function removeCustomDomain(string $siteId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE sites SET custom_domain = NULL, custom_domain_verified = 0, updated_at = ? WHERE id = ?'
        );
        $stmt->execute([time(), $siteId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Set custom domain verification status.
     */
    public function setDomainVerified(string $siteId, int $status): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE sites SET custom_domain_verified = ?, updated_at = ? WHERE id = ?'
        );
        $stmt->execute([$status, time(), $siteId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Update site status (active, suspended, deleted).
     */
    public function setStatus(string $siteId, string $status): bool
    {
        if (!in_array($status, [self::STATUS_ACTIVE, self::STATUS_SUSPENDED, self::STATUS_DELETED], true)) {
            throw new RuntimeException("Invalid site status: {$status}");
        }

        $stmt = $this->db->prepare(
            'UPDATE sites SET status = ?, updated_at = ? WHERE id = ?'
        );
        $stmt->execute([$status, time(), $siteId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Soft-delete a site (sets status = 'deleted').
     */
    public function softDelete(string $siteId): bool
    {
        return $this->setStatus($siteId, self::STATUS_DELETED);
    }

    /**
     * Get sites with custom domains pending verification.
     *
     * @return array Sites where custom_domain_verified = 0 and custom_domain IS NOT NULL
     */
    public function getPendingDomainVerifications(): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM sites
             WHERE custom_domain IS NOT NULL AND custom_domain_verified = 0'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get sites with verified custom domains that have expiring SSL.
     * (Placeholder for ssl_renewal job — selects verified sites.)
     */
    public function getSitesNeedingSslRenewal(): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM sites WHERE custom_domain_verified = 1'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Permanently delete sites that have been soft-deleted for longer than the quarantine period.
     *
     * @param int $olderThanTimestamp Sites deleted before this timestamp are purged.
     * @return int Number of sites deleted
     */
    public function purgeDeletedOlderThan(int $olderThanTimestamp): int
    {
        $stmt = $this->db->prepare(
            'DELETE FROM sites WHERE status = ? AND updated_at < ?'
        );
        $stmt->execute([self::STATUS_DELETED, $olderThanTimestamp]);
        return $stmt->rowCount();
    }

    /**
     * Count active sites in a workspace (for quota enforcement).
     */
    public function countActiveInWorkspace(int $workspaceId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM sites WHERE workspace_id = ? AND status = ?'
        );
        $stmt->execute([$workspaceId, self::STATUS_ACTIVE]);
        return (int) $stmt->fetchColumn();
    }
}
