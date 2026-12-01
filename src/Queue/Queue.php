<?php

declare(strict_types=1);

namespace Kenthu\Queue;

use Kenthu\Core\Container;
use Kenthu\Database\Connection;
use RuntimeException;

/**
 * Database-backed background job queue (SQLite/MySQL/PgSQL).
 */
final class Queue
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Container $container
    ) {
    }

    /**
     * @param class-string<JobInterface> $jobClass
     * @param array<string, mixed> $payload
     */
    public function push(string $jobClass, array $payload = []): void
    {
        $this->ensureTable();
        $stmt = $this->connection->pdo()->prepare(
            'INSERT INTO jobs (job_class, payload, locked_at, created_at) VALUES (?, ?, NULL, ?)'
        );
        $stmt->execute([$jobClass, json_encode($payload, JSON_THROW_ON_ERROR), gmdate('c')]);
    }

    public function workNext(): bool
    {
        $this->ensureTable();
        $pdo = $this->connection->pdo();
        $row = $pdo->query('SELECT id, job_class, payload FROM jobs WHERE locked_at IS NULL ORDER BY id ASC LIMIT 1')->fetch();
        if (!is_array($row)) {
            return false;
        }

        // Atomic claim prevents duplicate execution across multi-node workers.
        $claim = $pdo->prepare('UPDATE jobs SET locked_at = ? WHERE id = ? AND locked_at IS NULL');
        $claim->execute([gmdate('c'), $row['id']]);
        if ($claim->rowCount() !== 1) {
            return false;
        }

        $jobClass = (string) $row['job_class'];
        $payload = json_decode((string) $row['payload'], true);
        if (!is_array($payload)) {
            $payload = [];
        }

        try {
            $job = $this->container->make($jobClass);
            if (!$job instanceof JobInterface) {
                throw new RuntimeException("Job [{$jobClass}] must implement JobInterface.");
            }
            $job->handle($payload);

            $del = $pdo->prepare('DELETE FROM jobs WHERE id = ?');
            $del->execute([$row['id']]);
            return true;
        } catch (\Throwable $e) {
            $unlock = $pdo->prepare('UPDATE jobs SET locked_at = NULL WHERE id = ?');
            $unlock->execute([$row['id']]);
            throw $e;
        }
    }

    private function ensureTable(): void
    {
        $this->connection->pdo()->exec(
            'CREATE TABLE IF NOT EXISTS jobs (id INTEGER PRIMARY KEY AUTOINCREMENT, job_class VARCHAR(255) NOT NULL, payload TEXT NOT NULL, locked_at VARCHAR(64) NULL, created_at VARCHAR(64) NOT NULL)'
        );
    }
}
