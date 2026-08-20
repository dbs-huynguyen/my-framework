<?php

namespace Core\Database;

use PDO;

abstract class Model
{
    protected static string $table;
    protected array $attributes = [];
    protected array $original = [];
    protected bool $exists = false;

    public function __construct(array $attributes = [])
    {
        $this->fill($attributes);
    }

    /**
     * Lấy tên bảng (có thể override ở model con)
     */
    public static function getTable(): string
    {
        if (isset(static::$table)) {
            return static::$table;
        }

        // Tự động chuyển User -> users
        $class = (new \ReflectionClass(static::class))->getShortName();
        return strtolower($class) . 's';
    }

    protected static function db(): PDO
    {
        return Connection::getPdo();
    }

    public function fill(array $attributes): static
    {
        foreach ($attributes as $key => $value) {
            $this->attributes[$key] = $value;
        }
        return $this;
    }

    public function __get(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    public function __set(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function toArray(): array
    {
        return $this->attributes;
    }

    // ==================== QUERY METHODS ====================

    public static function query(): QueryBuilder
    {
        $table = static::getTable();
        $pdo = Connection::getPdo();
        return new QueryBuilder($pdo, $table, static::class);
    }

    public static function where(string $column, mixed $operator = null, mixed $value = null): QueryBuilder
    {
        return static::query()->where($column, $operator, $value);
    }

    public static function whereIn(string $column, array $vales): QueryBuilder
    {
        return static::query()->whereIn($column, $vales);
    }


    public static function orderBy(string $column, string $direction = 'ASC'): QueryBuilder
    {
        return static::query()->orderBy($column, $direction);
    }

    /**
     * Cho phép QueryBuilder gọi
     */
    public static function newFromBuilder(array $attributes): static
    {
        $model = new static();
        $model->attributes = $attributes;
        $model->original = $attributes;
        $model->exists = true;
        return $model;
    }

    public static function all(): array
    {
        return static::query()->get();
    }

    public static function find(int|string $id): ?static
    {
        return static::query()->where('id', $id)->first();
    }

    // ==================== MUTATION METHODS ====================

    public static function create(array $attributes): static
    {
        $model = new static($attributes);
        $model->save();
        return $model;
    }

    public function save(): bool
    {
        if ($this->exists) {
            return $this->performUpdate();
        }

        return $this->performInsert();
    }

    protected function performInsert(): bool
    {
        $table = static::getTable();
        $columns = array_keys($this->attributes);
        $placeholders = array_fill(0, count($columns), '?');

        $sql = sprintf(
            "INSERT INTO `%s` (`%s`) VALUES (%s)",
            $table,
            implode('`, `', $columns),
            implode(', ', $placeholders),
        );

        $stmt = static::db()->prepare($sql);
        $result = $stmt->execute(array_values($this->attributes));

        if ($result) {
            $this->attributes['id'] = static::db()->lastInsertId();
            $this->exists = true;
            $this->original = $this->attributes;
        }

        return $result;
    }

    protected function performUpdate(): bool
    {
        $table = static::getTable();
        $id = $this->attributes['id'] ?? null;

        if (!$id) {
            return false;
        }

        $sets = [];
        $values = [];

        foreach ($this->attributes as $key => $value) {
            if ($key === 'id') {
                continue;
            }
            $sets[] = "`{$key}` = ?";
            $values[] = $value;
        }

        $values[] = $id;

        $sql = sprintf(
            "UPDATE `%s` SET %s WHERE `id` = ?",
            $table,
            implode(', ', $sets),
        );

        $stmt = static::db()->prepare($sql);
        $result = $stmt->execute($values);

        if ($result) {
            $this->original = $this->attributes;
        }

        return $result;
    }

    public function delete(): bool
    {
        if (!$this->exists) {
            return false;
        }

        $table = static::getTable();
        $stmt = static::db()->prepare("DELETE FROM `{$table}` WHERE `id` = ?");
        $result = $stmt->execute([$this->attributes['id']]);

        if ($result) {
            $this->exists = false;
        }

        return $result;
    }

    public function update(array $attributes): bool
    {
        $this->fill($attributes);
        return $this->save();
    }

}
