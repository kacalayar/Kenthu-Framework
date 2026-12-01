<?php

declare(strict_types=1);

namespace Kenthu\Database;

use PDO;
use RuntimeException;

/**
 * Simple SQLite/MySQL/PgSQL migration runner tracking executed files in `migrations`.
 */
final class Migrator
{
    public function __construct(
        private readonly Connection $connection,
        private readonly string $migrationsPath
    ) {
    }

    /** @return list<string> */
    public function migrate(): array
    {
        $this->ensureTable();
        $ran = $this->ranMigrations();
        $files = $this->migrationFiles();
        $executed = [];

        foreach ($files as $file) {
            $name = basename($file, '.php');
            if (in_array($name, $ran, true)) {
                continue;
            }

            $migration = require $file;
            if (!is_array($migration) || !is_callable($migration['up'] ?? null)) {
                throw new RuntimeException("Migration [{$name}] must return an array with an 'up' callable.");
            }

            $this->connection->transaction(function (Connection $conn) use ($migration, $name): void {
                $pdo = $conn->pdo();
                $migration['up']($pdo);

                $stmt = $pdo->prepare('INSERT INTO migrations (migration, ran_at) VALUES (?, ?)');
                $stmt->execute([$name, gmdate('c')]);
            });
            $executed[] = $name;
        }

        return $executed;
    }

    /** @return list<string> */
    public function rollback(int $steps = 1): array
    {
        $this->ensureTable();
        $pdo = $this->connection->pdo();
        $stmt = $pdo->prepare('SELECT migration FROM migrations ORDER BY id DESC LIMIT ?');
        $stmt->execute([max(1, $steps)]);
        $toRollback = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $rolledBack = [];
        foreach ($toRollback as $name) {
            $file = $this->migrationsPath . '/' . $name . '.php';
            if (is_file($file)) {
                $migration = require $file;
                if (is_array($migration) && is_callable($migration['down'] ?? null)) {
                    $migration['down']($pdo);
                }
            }
            $del = $pdo->prepare('DELETE FROM migrations WHERE migration = ?');
            $del->execute([$name]);
            $rolledBack[] = (string) $name;
        }

        return $rolledBack;
    }

    private function ensureTable(): void
    {
        $this->connection->pdo()->exec(
            'CREATE TABLE IF NOT EXISTS migrations (id INTEGER PRIMARY KEY AUTOINCREMENT, migration VARCHAR(255) NOT NULL UNIQUE, ran_at VARCHAR(64) NOT NULL)'
        );
    }

    /** @return list<string> */
    private function ranMigrations(): array
    {
        $rows = $this->connection->pdo()->query('SELECT migration FROM migrations ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
        return array_map('strval', $rows);
    }

    /** @return list<string> */
    private function migrationFiles(): array
    {
        if (!is_dir($this->migrationsPath)) {
            return [];
        }
        $files = glob($this->migrationsPath . '/*.php') ?: [];
        sort($files);
        return $files;
    }
}
