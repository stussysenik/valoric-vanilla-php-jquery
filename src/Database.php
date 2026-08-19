<?php

declare(strict_types=1);

namespace Valoric;

use PDO;

class Database
{
    private static ?PDO $instance = null;

    /** Close the cached connection (for tests / long-running processes). */
    public static function resetConnection(): void
    {
        self::$instance = null;
    }

    public static function connection(): PDO
    {
        if (self::$instance === null) {
            $envPath = getenv('DB_PATH');
            if ($envPath !== false && $envPath !== '') {
                $path = $envPath;
                $dir = dirname($path);
            } else {
                $dir = dirname(__DIR__);
                $path = $dir . '/data/valoric.sqlite';
            }
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            self::$instance = new PDO('sqlite:' . $path);
            self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::$instance->exec('PRAGMA journal_mode=WAL');
            self::initSchema(self::$instance);
        }
        return self::$instance;
    }

    private static function initSchema(PDO $db): void
    {
        $db->exec('
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT UNIQUE NOT NULL,
                password_hash TEXT NOT NULL,
                tier TEXT DEFAULT "starter",
                stripe_customer_id TEXT,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            )
        ');

        $db->exec('
            CREATE TABLE IF NOT EXISTS workspaces (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                owner_id INTEGER NOT NULL,
                name TEXT NOT NULL DEFAULT "Default",
                created_at INTEGER NOT NULL,
                FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ');

        $db->exec('
            CREATE TABLE IF NOT EXISTS projects (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                workspace_id INTEGER NOT NULL,
                name TEXT NOT NULL,
                params_json TEXT NOT NULL DEFAULT "{}",
                html TEXT NOT NULL DEFAULT "",
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE
            )
        ');

        $db->exec('
            CREATE TABLE IF NOT EXISTS sessions (
                id TEXT PRIMARY KEY,
                user_id INTEGER NOT NULL,
                workspace_id INTEGER NOT NULL,
                csrf_token TEXT NOT NULL,
                ip_hash TEXT NOT NULL,
                user_agent_hash TEXT NOT NULL,
                created_at INTEGER NOT NULL,
                last_activity_at INTEGER NOT NULL,
                expires_at INTEGER NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE
            )
        ');

        $db->exec('
            CREATE TABLE IF NOT EXISTS rate_limits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                key_type TEXT NOT NULL,
                key_value TEXT NOT NULL,
                action TEXT NOT NULL,
                window_start INTEGER NOT NULL
            )
        ');

        $db->exec('
            CREATE TABLE IF NOT EXISTS stripe_events (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                event_id TEXT UNIQUE NOT NULL,
                type TEXT NOT NULL,
                payload_json TEXT NOT NULL,
                processed_at INTEGER NOT NULL
            )
        ');

        $db->exec('CREATE INDEX IF NOT EXISTS idx_projects_workspace ON projects(workspace_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_workspaces_owner ON workspaces(owner_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_sessions_user ON sessions(user_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_sessions_expires ON sessions(expires_at)');
        $db->exec(
            'CREATE INDEX IF NOT EXISTS idx_rate_limits_key ON rate_limits(key_type, key_value, action, window_start)'
        );
        $db->exec('CREATE INDEX IF NOT EXISTS idx_stripe_events_event_id ON stripe_events(event_id)');

        // Phase 4: Publish & Export
        self::initPhase4Schema($db);

        // Backward-compat: projects may have a legacy user_id column
        self::ensureProjectWorkspaceId($db);
    }

    /**
     * Phase 4 schema: builds, sites, site_versions.
     */
    private static function initPhase4Schema(PDO $db): void
    {
        $db->exec('
            CREATE TABLE IF NOT EXISTS builds (
                id TEXT PRIMARY KEY,
                workspace_id INTEGER NOT NULL,
                project_id INTEGER NOT NULL,
                triggered_by INTEGER NOT NULL,
                type TEXT NOT NULL CHECK (type IN ("export", "publish")),
                status TEXT NOT NULL DEFAULT "pending"
                                        CHECK (status IN ("pending", "building", "completed", "failed")),
                storage_key TEXT,
                error_message TEXT,
                created_at INTEGER NOT NULL,
                completed_at INTEGER,
                FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
                FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
                FOREIGN KEY (triggered_by) REFERENCES users(id) ON DELETE CASCADE
            )
        ');

        $db->exec('
            CREATE TABLE IF NOT EXISTS sites (
                id TEXT PRIMARY KEY,
                workspace_id INTEGER NOT NULL,
                project_id INTEGER NOT NULL,
                subdomain TEXT NOT NULL UNIQUE,
                custom_domain TEXT UNIQUE,
                custom_domain_verified INTEGER NOT NULL DEFAULT 0,
                current_version INTEGER NOT NULL DEFAULT 0,
                published_by INTEGER NOT NULL,
                status TEXT NOT NULL DEFAULT "active"
                                        CHECK (status IN ("active", "suspended", "deleted")),
                created_at INTEGER NOT NULL,
                updated_at INTEGER NOT NULL,
                FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
                FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
                FOREIGN KEY (published_by) REFERENCES users(id) ON DELETE CASCADE
            )
        ');

        $db->exec('
            CREATE TABLE IF NOT EXISTS site_versions (
                id TEXT PRIMARY KEY,
                site_id TEXT NOT NULL,
                version INTEGER NOT NULL,
                build_id TEXT NOT NULL,
                storage_key TEXT NOT NULL,
                manifest TEXT NOT NULL,
                published_by INTEGER NOT NULL,
                created_at INTEGER NOT NULL,
                UNIQUE(site_id, version),
                FOREIGN KEY (site_id) REFERENCES sites(id) ON DELETE CASCADE,
                FOREIGN KEY (build_id) REFERENCES builds(id) ON DELETE CASCADE,
                FOREIGN KEY (published_by) REFERENCES users(id) ON DELETE CASCADE
            )
        ');

        // Indexes
        $db->exec('CREATE INDEX IF NOT EXISTS idx_builds_project ON builds(project_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_builds_workspace ON builds(workspace_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_builds_status ON builds(status)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_sites_workspace ON sites(workspace_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_sites_project ON sites(project_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_sites_subdomain ON sites(subdomain)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_site_versions_site ON site_versions(site_id)');
    }

    /**
     * Backfill workspace_id on legacy projects that predate the column.
     */
    private static function ensureProjectWorkspaceId(PDO $db): void
    {
        $cols = $db->query('PRAGMA table_info(projects)')->fetchAll();
        $hasWorkspaceId = false;
        $hasUserId = false;
        foreach ($cols as $col) {
            if ($col['name'] === 'workspace_id') {
                $hasWorkspaceId = true;
            }
            if ($col['name'] === 'user_id') {
                $hasUserId = true;
            }
        }
        if (!$hasWorkspaceId) {
            $db->exec(
                'ALTER TABLE projects ADD COLUMN workspace_id INTEGER REFERENCES workspaces(id) ON DELETE CASCADE'
            );
        }
    }
}
