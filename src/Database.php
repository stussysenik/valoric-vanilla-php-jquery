<?php

declare(strict_types=1);

namespace Valoric;

use PDO;

class Database
{
    private static ?PDO $instance = null;

    public static function connection(): PDO
    {
        if (self::$instance === null) {
            $dir = dirname(__DIR__);
            $path = $dir . '/data/valoric.sqlite';
            if (!is_dir($dir . '/data')) {
                mkdir($dir . '/data', 0755, true);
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
            CREATE TABLE IF NOT EXISTS projects (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                name TEXT NOT NULL,
                params_json TEXT NOT NULL DEFAULT "{}",
                html TEXT NOT NULL DEFAULT "",
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ');

        $db->exec('CREATE INDEX IF NOT EXISTS idx_projects_user ON projects(user_id)');
    }
}
