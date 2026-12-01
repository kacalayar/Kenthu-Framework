<?php

declare(strict_types=1);

namespace Kenthu\Core;

use Kenthu\Database\Connection;

/**
 * Shared PDO-backed cache for multi-node / multi-replica deployments.
 */
final class DatabaseCache implements CacheInterface
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->ensureTable();
        $stmt = $this->connection->pdo()->prepare('SELECT value, expires_at FROM cache WHERE cache_key = ?');
        $stmt->execute([$key]);
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return $default;
        }

        if ($row['expires_at'] !== null && time() > (int) $row['expires_at']) {
            $this->forget($key);
            return $default;
        }

        return json_decode((string) $row['value'], true);
    }

    public function put(string $key, mixed $value, ?int $ttlSeconds = 3600): void
    {
        $this->ensureTable();
        $expiresAt = $ttlSeconds === null ? null : time() + $ttlSeconds;
        $encoded = json_encode($value, JSON_THROW_ON_ERROR);

        $pdo = $this->connection->pdo();
        $del = $pdo->prepare('DELETE FROM cache WHERE cache_key = ?');
        $del->execute([$key]);

        $ins = $pdo->prepare('INSERT INTO cache (cache_key, value, expires_at) VALUES (?, ?, ?)');
        $ins->execute([$key, $encoded, $expiresAt]);
    }

    public function remember(string $key, int $ttlSeconds, callable $callback): mixed
    {
        $sentinel = new \stdClass();
        $cached = $this->get($key, $sentinel);
        if ($cached !== $sentinel) {
            return $cached;
        }

        $value = $callback();
        $this->put($key, $value, $ttlSeconds);
        return $value;
    }

    public function forget(string $key): void
    {
        $this->ensureTable();
        $stmt = $this->connection->pdo()->prepare('DELETE FROM cache WHERE cache_key = ?');
        $stmt->execute([$key]);
    }

    private function ensureTable(): void
    {
        $this->connection->pdo()->exec(
            'CREATE TABLE IF NOT EXISTS cache (cache_key VARCHAR(255) PRIMARY KEY, value TEXT NOT NULL, expires_at INTEGER NULL)'
        );
    }
}
