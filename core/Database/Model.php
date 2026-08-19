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

    public static function all(): array
    {
        $table = static::getTable();
        $stmt = static::db()->query("SELECT * FROM `{$table}`");
        $rows = $stmt->fetchAll();

        return array_map(fn($row) => static::newFromBuilder($row), $rows);
    }

    public static function find(int|string $id): ?static
    {
        $table = static::getTable();
        $stmt = static::db()->prepare("SELECT * FROM `{$table}` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ? static::newFromBuilder($row) : null;
    }

    public static function where(string $column, mixed $value): array
    {
        $table = static::getTable();
        $stmt = static::db()->prepare("SELECT * FROM `{$table}` WHERE `{$column}` = ?");
        $stmt->execute([$value]);
        $rows = $stmt->fetchAll();

        return array_map(fn($row) => static::newFromBuilder($row), $rows);
    }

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

    /**
     * Tạo instance từ dữ liệu database
     */
    protected static function newFromBuilder(array $attributes): static
    {
        $model = new static();
        $model->attributes = $attributes;
        $model->original = $attributes;
        $model->exists = true;
        return $model;
    }

}
