<?php

declare(strict_types=1);

namespace Kenthu\Database;

use InvalidArgumentException;
use PDO;

/**
 * SQL-Injection-safe fluent Query Builder using strict identifier allowlists and prepared statements.
 */
final class QueryBuilder
{
    private const ALLOWED_OPERATORS = ['=', '!=', '<>', '<', '>', '<=', '>=', 'LIKE', 'NOT LIKE'];
    private const ALLOWED_JOINS = ['INNER', 'LEFT', 'RIGHT'];

    private string $table;

    /** @var list<string> */
    private array $columns = ['*'];

    /** @var list<array{type: string, table: string, first: string, operator: string, second: string}> */
    private array $joins = [];

    /** @var list<array{boolean: string, sql: string, bindings: list<mixed>}> */
    private array $wheres = [];

    /** @var list<string> */
    private array $groupBy = [];
    private ?string $orderBy = null;
    private ?int $limit = null;
    private ?int $offset = null;

    public function __construct(
        private readonly PDO $pdo,
        string $table,
        private readonly ?Connection $connection = null
    ) {
        $this->table = $this->assertIdentifier($table);
    }

    /** @param list<string> $columns */
    public function select(array $columns): self
    {
        $this->columns = array_map(
            fn (string $col) => ($col === '*' || preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*\.\*$/', $col) === 1)
                ? $col
                : $this->assertIdentifier($col),
            $columns
        );
        return $this;
    }

    public function join(string $table, string $first, string $operator, string $second, string $type = 'INNER'): self
    {
        $joinType = strtoupper(trim($type));
        if (!in_array($joinType, self::ALLOWED_JOINS, true)) {
            throw new InvalidArgumentException("Disallowed JOIN type [{$type}].");
        }

        $op = strtoupper(trim($operator));
        if (!in_array($op, self::ALLOWED_OPERATORS, true)) {
            throw new InvalidArgumentException("Disallowed SQL operator [{$operator}].");
        }

        $this->joins[] = [
            'type' => $joinType,
            'table' => $this->assertIdentifier($table),
            'first' => $this->assertIdentifier($first),
            'operator' => $op,
            'second' => $this->assertIdentifier($second),
        ];

        return $this;
    }

    public function leftJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->join($table, $first, $operator, $second, 'LEFT');
    }

    public function where(string $column, string $operator, mixed $value, string $boolean = 'AND'): self
    {
        $col = $this->assertIdentifier($column);
        $op = strtoupper(trim($operator));

        if (!in_array($op, self::ALLOWED_OPERATORS, true)) {
            throw new InvalidArgumentException("Disallowed SQL operator [{$operator}].");
        }

        $bool = strtoupper($boolean) === 'OR' ? 'OR' : 'AND';
        $this->wheres[] = ['boolean' => $bool, 'sql' => "{$col} {$op} ?", 'bindings' => [$value]];
        return $this;
    }

    public function orWhere(string $column, string $operator, mixed $value): self
    {
        return $this->where($column, $operator, $value, 'OR');
    }

    public function whereNull(string $column): self
    {
        $col = $this->assertIdentifier($column);
        $this->wheres[] = ['boolean' => 'AND', 'sql' => "{$col} IS NULL", 'bindings' => []];
        return $this;
    }

    public function whereNotNull(string $column): self
    {
        $col = $this->assertIdentifier($column);
        $this->wheres[] = ['boolean' => 'AND', 'sql' => "{$col} IS NOT NULL", 'bindings' => []];
        return $this;
    }

    /** @param list<string> $columns */
    public function groupBy(string ...$columns): self
    {
        $this->groupBy = array_map($this->assertIdentifier(...), $columns);
        return $this;
    }

    /** @param list<mixed> $values */
    public function whereIn(string $column, array $values): self
    {
        $col = $this->assertIdentifier($column);
        if ($values === []) {
            $this->wheres[] = ['boolean' => 'AND', 'sql' => '1 = 0', 'bindings' => []];
            return $this;
        }

        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->wheres[] = ['boolean' => 'AND', 'sql' => "{$col} IN ({$placeholders})", 'bindings' => array_values($values)];
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $col = $this->assertIdentifier($column);
        $dir = strtoupper(trim($direction));

        if (!in_array($dir, ['ASC', 'DESC'], true)) {
            throw new InvalidArgumentException("Invalid ORDER BY direction [{$direction}].");
        }

        $this->orderBy = "{$col} {$dir}";
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = max(0, $limit);
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = max(0, $offset);
        return $this;
    }

    /** @return list<array<string, mixed>> */
    public function get(): array
    {
        [$sql, $bindings] = $this->compileSelect();
        $stmt = $this->execute($sql, $bindings);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function first(): ?array
    {
        $this->limit(1);
        $rows = $this->get();
        return $rows[0] ?? null;
    }

    public function count(): int
    {
        [$whereSql, $bindings] = $this->compileWhere();
        $joinSql = '';
        foreach ($this->joins as $j) {
            $joinSql .= sprintf(' %s JOIN %s ON %s %s %s', $j['type'], $j['table'], $j['first'], $j['operator'], $j['second']);
        }
        $sql = sprintf('SELECT COUNT(*) FROM %s%s%s', $this->table, $joinSql, $whereSql);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($bindings);
        return (int) $stmt->fetchColumn();
    }

    /** @return array{data: list<array<string, mixed>>, meta: array{total: int, per_page: int, current_page: int, last_page: int}} */
    public function paginate(int $perPage = 15, int $page = 1): array
    {
        $perPage = max(1, $perPage);
        $page = max(1, $page);
        $total = $this->count();
        $lastPage = max(1, (int) ceil($total / $perPage));

        $rows = (clone $this)
            ->limit($perPage)
            ->offset(($page - 1) * $perPage)
            ->get();

        return [
            'data' => $rows,
            'meta' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => $lastPage,
            ],
        ];
    }

    /** @param array<string, mixed> $data */
    public function insert(array $data): int|string
    {
        if ($data === []) {
            throw new InvalidArgumentException('Insert data cannot be empty.');
        }

        $cols = array_map($this->assertIdentifier(...), array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($cols), '?'));
        $sql = sprintf('INSERT INTO %s (%s) VALUES (%s)', $this->table, implode(', ', $cols), $placeholders);

        $stmt = $this->execute($sql, array_values($data));

        return $this->pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(array $data): int
    {
        if ($data === []) {
            throw new InvalidArgumentException('Update data cannot be empty.');
        }

        $sets = [];
        $bindings = [];
        foreach ($data as $col => $val) {
            $sets[] = $this->assertIdentifier((string) $col) . ' = ?';
            $bindings[] = $val;
        }

        [$whereSql, $whereBindings] = $this->compileWhere();
        $sql = sprintf('UPDATE %s SET %s%s', $this->table, implode(', ', $sets), $whereSql);

        $stmt = $this->execute($sql, array_merge($bindings, $whereBindings));

        return $stmt->rowCount();
    }

    public function delete(): int
    {
        [$whereSql, $whereBindings] = $this->compileWhere();
        $sql = sprintf('DELETE FROM %s%s', $this->table, $whereSql);

        $stmt = $this->execute($sql, $whereBindings);

        return $stmt->rowCount();
    }

    /** @param list<mixed> $bindings */
    private function execute(string $sql, array $bindings): \PDOStatement
    {
        $start = hrtime(true);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($bindings);
        $this->connection?->recordQuery($sql, (hrtime(true) - $start) / 1_000_000);
        return $stmt;
    }

    /** @return array{0: string, 1: list<mixed>} */
    private function compileSelect(): array
    {
        $sql = sprintf('SELECT %s FROM %s', implode(', ', $this->columns), $this->table);
        foreach ($this->joins as $j) {
            $sql .= sprintf(' %s JOIN %s ON %s %s %s', $j['type'], $j['table'], $j['first'], $j['operator'], $j['second']);
        }

        [$whereSql, $bindings] = $this->compileWhere();
        $sql .= $whereSql;

        if ($this->groupBy !== []) {
            $sql .= ' GROUP BY ' . implode(', ', $this->groupBy);
        }
        if ($this->orderBy !== null) {
            $sql .= ' ORDER BY ' . $this->orderBy;
        }
        if ($this->limit !== null) {
            $sql .= ' LIMIT ?';
            $bindings[] = $this->limit;
        }
        if ($this->offset !== null) {
            $sql .= ' OFFSET ?';
            $bindings[] = $this->offset;
        }

        return [$sql, $bindings];
    }

    /** @return array{0: string, 1: list<mixed>} */
    private function compileWhere(): array
    {
        if ($this->wheres === []) {
            return ['', []];
        }

        $parts = [];
        $bindings = [];
        foreach ($this->wheres as $i => $w) {
            $prefix = $i === 0 ? '' : " {$w['boolean']} ";
            $parts[] = $prefix . $w['sql'];
            array_push($bindings, ...$w['bindings']);
        }

        return [' WHERE ' . implode('', $parts), $bindings];
    }

    private function assertIdentifier(string $identifier): string
    {
        if (preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*(\.[a-zA-Z_][a-zA-Z0-9_]*)?$/', $identifier) !== 1) {
            throw new InvalidArgumentException("Invalid SQL identifier [{$identifier}].");
        }
        return $identifier;
    }
}
