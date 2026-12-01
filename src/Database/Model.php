<?php

declare(strict_types=1);

namespace Kenthu\Database;

use JsonSerializable;
use RuntimeException;

/**
 * Lightweight Model with hasOne, hasMany, belongsTo, belongsToMany, and eager loading (with).
 */
abstract class Model implements JsonSerializable
{
    protected static string $table = '';
    protected static string $primaryKey = 'id';
    protected static bool $timestamps = false;
    protected static bool $softDeletes = false;

    /** @var list<string> */
    protected array $hidden = [];

    /** @var (callable(): Connection)|null */
    private static $connectionResolver = null;

    /** @var array<string, mixed> */
    private array $attributes = [];

    /** @var array<string, mixed> */
    private array $relations = [];

    /** @param array<string, mixed> $attributes */
    public function __construct(array $attributes = [])
    {
        $this->attributes = $attributes;
    }

    /** @param callable(): Connection $resolver */
    public static function setConnectionResolver(callable $resolver): void
    {
        self::$connectionResolver = $resolver;
    }

    public static function connection(): Connection
    {
        if (self::$connectionResolver === null) {
            throw new RuntimeException('Model connection resolver is not configured.');
        }
        return (self::$connectionResolver)();
    }

    public static function tableName(): string
    {
        if (static::$table !== '') {
            return static::$table;
        }
        $parts = explode('\\', static::class);
        return strtolower(end($parts)) . 's';
    }

    public static function query(): ModelQuery
    {
        $builder = self::connection()->table(static::tableName());
        if (static::$softDeletes) {
            $builder->whereNull('deleted_at');
        }
        return new ModelQuery(static::class, $builder);
    }

    public static function withTrashed(): ModelQuery
    {
        return new ModelQuery(static::class, self::connection()->table(static::tableName()));
    }

    public static function onlyTrashed(): ModelQuery
    {
        return new ModelQuery(
            static::class,
            self::connection()->table(static::tableName())->whereNotNull('deleted_at')
        );
    }

    public static function find(int|string $id): ?static
    {
        return static::query()->where(static::$primaryKey, '=', $id)->first();
    }

    /** @return list<static> */
    public static function all(): array
    {
        return static::query()->get();
    }

    public static function where(string $column, string $operator, mixed $value): ModelQuery
    {
        return static::query()->where($column, $operator, $value);
    }

    public static function with(string ...$relations): ModelQuery
    {
        return static::query()->with(...$relations);
    }

    /** @param array<string, mixed> $data */
    public static function create(array $data): static
    {
        if (static::$timestamps) {
            $now = gmdate('c');
            $data['created_at'] ??= $now;
            $data['updated_at'] ??= $now;
        }
        $id = self::connection()->table(static::tableName())->insert($data);
        return static::find($id) ?? new static(array_merge([static::$primaryKey => $id], $data));
    }

    public function save(): bool
    {
        $pk = static::$primaryKey;
        $data = $this->attributes;

        if (static::$timestamps) {
            $now = gmdate('c');
            $data['updated_at'] = $now;
            $this->attributes['updated_at'] = $now;
            if (!isset($data[$pk])) {
                $data['created_at'] ??= $now;
                $this->attributes['created_at'] = $data['created_at'];
            }
        }

        if (isset($data[$pk])) {
            $id = $data[$pk];
            unset($data[$pk]);
            return self::connection()->table(static::tableName())->where($pk, '=', $id)->update($data) >= 0;
        }

        $id = self::connection()->table(static::tableName())->insert($data);
        $this->attributes[$pk] = $id;
        return true;
    }

    public function delete(): bool
    {
        $pk = static::$primaryKey;
        $id = $this->attributes[$pk] ?? null;
        if ($id === null) {
            return false;
        }

        if (static::$softDeletes) {
            $now = gmdate('c');
            $this->attributes['deleted_at'] = $now;
            return self::connection()->table(static::tableName())->where($pk, '=', $id)->update(['deleted_at' => $now]) > 0;
        }

        return self::connection()->table(static::tableName())->where($pk, '=', $id)->delete() > 0;
    }

    public function restore(): bool
    {
        $pk = static::$primaryKey;
        $id = $this->attributes[$pk] ?? null;
        if (!static::$softDeletes || $id === null) {
            return false;
        }

        $this->attributes['deleted_at'] = null;
        return self::connection()->table(static::tableName())->where($pk, '=', $id)->update(['deleted_at' => null]) > 0;
    }

    public function forceDelete(): bool
    {
        $pk = static::$primaryKey;
        $id = $this->attributes[$pk] ?? null;
        if ($id === null) {
            return false;
        }

        return self::connection()->table(static::tableName())->where($pk, '=', $id)->delete() > 0;
    }

    public function __set(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    /** @return array{type: string, model: class-string<Model>, foreignKey: string, ownerKey: string} */
    protected function hasOne(string $related, string $foreignKey, ?string $localKey = null): array
    {
        return [
            'type' => 'hasOne',
            'model' => $related,
            'foreignKey' => $foreignKey,
            'ownerKey' => $localKey ?? static::$primaryKey,
        ];
    }

    /** @return array{type: string, model: class-string<Model>, foreignKey: string, ownerKey: string} */
    protected function hasMany(string $related, string $foreignKey, ?string $localKey = null): array
    {
        return [
            'type' => 'hasMany',
            'model' => $related,
            'foreignKey' => $foreignKey,
            'ownerKey' => $localKey ?? static::$primaryKey,
        ];
    }

    /** @return array{type: string, model: class-string<Model>, foreignKey: string, ownerKey: string} */
    protected function belongsTo(string $related, string $foreignKey, string $ownerKey = 'id'): array
    {
        return [
            'type' => 'belongsTo',
            'model' => $related,
            'foreignKey' => $foreignKey,
            'ownerKey' => $ownerKey,
        ];
    }

    /**
     * @param class-string<Model> $related
     */
    protected function belongsToMany(
        string $related,
        string $pivotTable,
        string $foreignPivotKey,
        string $relatedPivotKey,
        ?string $parentKey = null,
        string $relatedKey = 'id'
    ): BelongsToManyRelation {
        $pKey = $parentKey ?? static::$primaryKey;
        return new BelongsToManyRelation(
            $this,
            [
                'type' => 'belongsToMany',
                'model' => $related,
                'pivotTable' => $pivotTable,
                'foreignPivotKey' => $foreignPivotKey,
                'relatedPivotKey' => $relatedPivotKey,
                'parentKey' => $pKey,
                'relatedKey' => $relatedKey,
            ]
        );
    }

    public function setRelation(string $name, mixed $value): void
    {
        $this->relations[$name] = $value;
    }

    public function __get(string $key): mixed
    {
        if (array_key_exists($key, $this->attributes)) {
            return $this->attributes[$key];
        }

        if (array_key_exists($key, $this->relations)) {
            return $this->relations[$key];
        }

        if (method_exists($this, $key)) {
            $def = $this->$key();
            if ($def instanceof BelongsToManyRelation) {
                $def = $def->definition;
            }
            return $this->relations[$key] = $this->resolveRelation($def);
        }

        return null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $out = $this->attributes;
        foreach ($this->hidden as $key) {
            unset($out[$key]);
        }
        foreach ($this->relations as $name => $rel) {
            if ($rel instanceof self) {
                $out[$name] = $rel->toArray();
            } elseif (is_array($rel)) {
                $out[$name] = array_map(fn ($item) => $item instanceof self ? $item->toArray() : $item, $rel);
            } else {
                $out[$name] = $rel;
            }
        }
        return $out;
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /** @param array<string, mixed> $def */
    private function resolveRelation(array $def): mixed
    {
        $related = $def['model'];
        if ($def['type'] === 'belongsToMany') {
            $localVal = $this->attributes[$def['parentKey']] ?? null;
            if ($localVal === null) {
                return [];
            }

            $relTable = $related::tableName();
            $pivot = $def['pivotTable'];
            $rows = self::connection()->table($relTable)
                ->select(["{$relTable}.*"])
                ->join($pivot, "{$pivot}.{$def['relatedPivotKey']}", '=', "{$relTable}.{$def['relatedKey']}")
                ->where("{$pivot}.{$def['foreignPivotKey']}", '=', $localVal)
                ->get();

            return array_map(fn (array $row) => new $related($row), $rows);
        }

        if ($def['type'] === 'belongsTo') {
            $fkVal = $this->attributes[$def['foreignKey']] ?? null;
            return $fkVal === null ? null : $related::where($def['ownerKey'], '=', $fkVal)->first();
        }

        $localVal = $this->attributes[$def['ownerKey']] ?? null;
        if ($localVal === null) {
            return $def['type'] === 'hasMany' ? [] : null;
        }

        $query = $related::where($def['foreignKey'], '=', $localVal);
        return $def['type'] === 'hasMany' ? $query->get() : $query->first();
    }
}

/**
 * Thin query wrapper for hydrating Model instances and batch eager-loading relations.
 *
 * @template T of Model
 */
final class ModelQuery
{
    /** @var list<string> */
    private array $eagerLoad = [];

    /** @param class-string<T> $modelClass */
    public function __construct(
        private readonly string $modelClass,
        private readonly QueryBuilder $builder
    ) {
    }

    public function where(string $column, string $operator, mixed $value): self
    {
        $this->builder->where($column, $operator, $value);
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->builder->orderBy($column, $direction);
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->builder->limit($limit);
        return $this;
    }

    public function with(string ...$relations): self
    {
        $this->eagerLoad = array_values(array_unique(array_merge($this->eagerLoad, $relations)));
        return $this;
    }

    /** @return list<T> */
    public function get(): array
    {
        $rows = $this->builder->get();
        $class = $this->modelClass;
        $models = array_map(fn (array $row) => new $class($row), $rows);

        if ($models !== [] && $this->eagerLoad !== []) {
            $this->loadRelations($models);
        }

        return $models;
    }

    /** @return T|null */
    public function first(): ?Model
    {
        $this->builder->limit(1);
        $models = $this->get();
        return $models[0] ?? null;
    }

    /** @return array{data: list<T>, meta: array{total: int, per_page: int, current_page: int, last_page: int}} */
    public function paginate(int $perPage = 15, int $page = 1): array
    {
        $perPage = max(1, $perPage);
        $page = max(1, $page);
        $total = $this->builder->count();
        $lastPage = max(1, (int) ceil($total / $perPage));

        $this->builder->limit($perPage)->offset(($page - 1) * $perPage);
        $models = $this->get();

        return [
            'data' => $models,
            'meta' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => $lastPage,
            ],
        ];
    }

    /** @param list<T> $models */
    private function loadRelations(array $models): void
    {
        $sample = $models[0];

        foreach ($this->eagerLoad as $relation) {
            if (!method_exists($sample, $relation)) {
                throw new RuntimeException("Relation [{$relation}] is not defined on [{$this->modelClass}].");
            }

            $def = $sample->$relation();
            if ($def instanceof BelongsToManyRelation) {
                $def = $def->definition;
            }
            $relatedClass = $def['model'];

            if ($def['type'] === 'belongsToMany') {
                $this->loadBelongsToMany($models, $relation, $def);
                continue;
            }

            $sourceKey = $def['type'] === 'belongsTo' ? $def['foreignKey'] : $def['ownerKey'];
            $targetKey = $def['type'] === 'belongsTo' ? $def['ownerKey'] : $def['foreignKey'];

            $keys = array_values(array_unique(array_filter(
                array_map(fn (Model $m) => $m->$sourceKey, $models),
                fn ($v) => $v !== null
            )));

            $relatedRows = $keys === []
                ? []
                : $relatedClass::query()->whereIn($targetKey, $keys)->get();

            $grouped = [];
            foreach ($relatedRows as $relModel) {
                $grouped[(string) $relModel->$targetKey][] = $relModel;
            }

            foreach ($models as $model) {
                $k = (string) ($model->$sourceKey ?? '');
                $matched = $grouped[$k] ?? [];
                $model->setRelation(
                    $relation,
                    $def['type'] === 'hasMany' ? $matched : ($matched[0] ?? null)
                );
            }
        }
    }

    /**
     * @param list<T> $models
     * @param array<string, mixed> $def
     */
    private function loadBelongsToMany(array $models, string $relation, array $def): void
    {
        $parentKey = $def['parentKey'];
        $keys = array_values(array_unique(array_filter(
            array_map(fn (Model $m) => $m->$parentKey, $models),
            fn ($v) => $v !== null
        )));

        if ($keys === []) {
            foreach ($models as $m) {
                $m->setRelation($relation, []);
            }
            return;
        }

        $pivots = Model::connection()->table($def['pivotTable'])
            ->whereIn($def['foreignPivotKey'], $keys)
            ->get();

        $relatedIds = array_values(array_unique(array_column($pivots, $def['relatedPivotKey'])));
        $relatedClass = $def['model'];
        $relatedKey = $def['relatedKey'];

        $relatedMap = [];
        if ($relatedIds !== []) {
            foreach ($relatedClass::query()->whereIn($relatedKey, $relatedIds)->get() as $rel) {
                $relatedMap[(string) $rel->$relatedKey] = $rel;
            }
        }

        $grouped = [];
        foreach ($pivots as $pivot) {
            $pKey = (string) $pivot[$def['foreignPivotKey']];
            $rKey = (string) $pivot[$def['relatedPivotKey']];
            if (isset($relatedMap[$rKey])) {
                $grouped[$pKey][] = $relatedMap[$rKey];
            }
        }

        foreach ($models as $model) {
            $k = (string) ($model->$parentKey ?? '');
            $model->setRelation($relation, $grouped[$k] ?? []);
        }
    }

    /** @param list<mixed> $values */
    public function whereIn(string $column, array $values): self
    {
        $this->builder->whereIn($column, $values);
        return $this;
    }
}

/**
 * Pivot relation helper providing attach(), detach(), sync(), and get() for belongsToMany.
 */
final class BelongsToManyRelation
{
    /** @param array{type: string, model: class-string<Model>, pivotTable: string, foreignPivotKey: string, relatedPivotKey: string, parentKey: string, relatedKey: string} $definition */
    public function __construct(
        private readonly Model $parent,
        public readonly array $definition
    ) {
    }

    /** @return list<Model> */
    public function get(): array
    {
        $pKey = $this->definition['parentKey'];
        $localVal = $this->parent->$pKey;
        if ($localVal === null) {
            return [];
        }

        $related = $this->definition['model'];
        $relTable = $related::tableName();
        $pivot = $this->definition['pivotTable'];

        $rows = Model::connection()->table($relTable)
            ->select(["{$relTable}.*"])
            ->join($pivot, "{$pivot}.{$this->definition['relatedPivotKey']}", '=', "{$relTable}.{$this->definition['relatedKey']}")
            ->where("{$pivot}.{$this->definition['foreignPivotKey']}", '=', $localVal)
            ->get();

        return array_map(fn (array $row) => new $related($row), $rows);
    }

    /** @param int|string|list<int|string> $ids */
    public function attach(int|string|array $ids): void
    {
        $parentId = $this->requireParentId();
        $idList = is_array($ids) ? $ids : [$ids];
        $table = Model::connection()->table($this->definition['pivotTable']);

        foreach ($idList as $id) {
            $table->insert([
                $this->definition['foreignPivotKey'] => $parentId,
                $this->definition['relatedPivotKey'] => $id,
            ]);
        }
    }

    /** @param int|string|list<int|string>|null $ids */
    public function detach(int|string|array|null $ids = null): int
    {
        $parentId = $this->requireParentId();
        $query = Model::connection()->table($this->definition['pivotTable'])
            ->where($this->definition['foreignPivotKey'], '=', $parentId);

        if ($ids !== null) {
            $query->whereIn($this->definition['relatedPivotKey'], is_array($ids) ? $ids : [$ids]);
        }

        return $query->delete();
    }

    /** @param list<int|string> $ids */
    public function sync(array $ids): void
    {
        $pdo = Model::connection()->pdo();
        $pdo->beginTransaction();
        try {
            $this->detach();
            $this->attach($ids);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private function requireParentId(): int|string
    {
        $pKey = $this->definition['parentKey'];
        $val = $this->parent->$pKey;
        if ($val === null) {
            throw new RuntimeException("Cannot modify pivot relation without parent [{$pKey}].");
        }
        return $val;
    }
}
