<?php

declare(strict_types=1);

namespace Kenthu\Database;

use InvalidArgumentException;
use PDO;

/**
 * Lazy PDO wrapper supporting SQLite, MySQL, and PostgreSQL with native prepared statements.
 */
final class Connection
{
    private ?PDO $pdo = null;
    private bool $logging = false;

    /** @var list<array{sql: string, ms: float}> */
    private array $queryLog = [];

    /** @param array<string, mixed> $config */
    public function __construct(private readonly array $config = [])
    {
    }

    public function enableQueryLog(): void
    {
        $this->logging = true;
    }

    public function recordQuery(string $sql, float $ms): void
    {
        if ($this->logging) {
            $this->queryLog[] = ['sql' => $sql, 'ms' => round($ms, 2)];
        }
    }

    /** @return list<array{sql: string, ms: float}> */
    public function getQueryLog(): array
    {
        return $this->queryLog;
    }

    public function pdo(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        $driver = (string) ($this->config['driver'] ?? 'sqlite');
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $dsn = match ($driver) {
            'sqlite' => $this->sqliteDsn((string) ($this->config['database'] ?? 'storage/database.sqlite')),
            'mysql' => sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $this->config['host'] ?? '127.0.0.1',
                $this->config['port'] ?? '3306',
                $this->config['database'] ?? ''
            ),
            'pgsql' => sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                $this->config['host'] ?? '127.0.0.1',
                $this->config['port'] ?? '5432',
                $this->config['database'] ?? ''
            ),
            default => throw new InvalidArgumentException("Unsupported database driver [{$driver}]."),
        };

        $username = $driver === 'sqlite' ? null : (string) ($this->config['username'] ?? '');
        $password = $driver === 'sqlite' ? null : (string) ($this->config['password'] ?? '');

        return $this->pdo = new PDO($dsn, $username, $password, $options);
    }

    public function table(string $table): QueryBuilder
    {
        return new QueryBuilder($this->pdo(), $table, $this);
    }

    /** Execute a callback inside a database transaction. */
    public function transaction(callable $callback): mixed
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $result = $callback($this);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function ping(): bool
    {
        try {
            $this->pdo()->query('SELECT 1');
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function sqliteDsn(string $database): string
    {
        if ($database === ':memory:') {
            return 'sqlite::memory:';
        }

        $dir = dirname($database);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return 'sqlite:' . $database;
    }
}
