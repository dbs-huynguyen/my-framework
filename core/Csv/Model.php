<?php

namespace Core\Csv;

abstract class Model
{
    /* -----------------------------------------------------------------
     |  Cấu hình (Model con sẽ override)
     |-----------------------------------------------------------------*/

    /** Tên file CSV (không cần đuôi .csv) */
    protected static string $file;

    /** Primary key */
    protected static string $primaryKey = 'id';

    /** Danh sách cột được phép sử dụng */
    protected static array $columns = [];

    /** Giá trị mặc định khi tạo mới */
    protected static array $defaults = [];

    /** Đường dẫn thư mục chứa CSV */
    protected static string $directory = 'storage/csv';

    /** Thư mục chứa file cache */
    protected static string $cacheDirectory = 'storage/cache/csv';

    /** Có sử dụng file .cache hay không. Tắt khi file rất lớn */
    protected static bool $useFileCache = true;

    /** TTL cache (giây). 0 = chỉ dựa vào filemtime */
    protected static int $cacheTtl = 0;

    /** Kích thước buffer khi ghi (bytes) */
    protected static int $writeBufferSize = 1024 * 1024; // 1MB

    /** Bật/tắt tự động commit khi request kết thúc */
    protected static bool $autoCommit = true;

    /** Danh sách các model class đang dirty (dùng cho shutdown) */
    protected static array $dirtyModels = [];

    /** Đã đăng ký shutdown function chưa */
    protected static bool $shutdownRegistered = false;

    /* -----------------------------------------------------------------
     |  Nội bộ
     |-----------------------------------------------------------------*/

    protected static array $staticCache = [];
    protected static array $isDirty = [];
    protected array $attributes = [];

    public function __construct(array $attributes = [])
    {
        $this->attributes = static::filterColumns($attributes);

        foreach (static::$defaults as $key => $value) {
            if (!array_key_exists($key, $this->attributes)) {
                $this->attributes[$key] = $value;
            }
        }
    }

    /* -----------------------------------------------------------------
     |  Đường dẫn & Helper
     |-----------------------------------------------------------------*/

    protected static function getFilePath(): string
    {
        $path = base_path(static::$directory . '/' . static::$file . '.csv');

        if (!file_exists($path)) {
            static::createEmptyFile($path);
        }

        return $path;
    }

    protected static function getCachePath(): string
    {
        $dir = base_path(static::$cacheDirectory);

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir . '/' . static::$file . '.cache';
    }

    protected static function createEmptyFile(string $path): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        // Tạo file với header từ $columns
        if (!empty(static::$columns)) {
            $handle = fopen($path, 'w');
            fputcsv($handle, static::$columns);
            fclose($handle);
        } else {
            file_put_contents($path, '');
        }
    }

    public static function filterColumns(array $data): array
    {
        if (empty(static::$columns)) {
            return $data;
        }

        $filtered = [];
        foreach (static::$columns as $column) {
            if (array_key_exists($column, $data)) {
                $filtered[$column] = $data[$column];
            }
        }

        return $filtered;
    }

    /* -----------------------------------------------------------------
     |  Caching / Load dữ liệu vào bộ nhớ
     |-----------------------------------------------------------------*/

    protected static function ensureLoaded(): void
    {
        $key = static::$file;

        if (isset(static::$staticCache[$key])) {
            return;
        }

        // Thử load từ file cache trước
        $cachePath = static::getCachePath();
        $csvPath = static::getFilePath();

        if (file_exists($cachePath)) {
            $cacheMtime = filemtime($cachePath);
            $csvMtime = filemtime($csvPath);

            $isValid = $csvMtime <= $cacheMtime;

            if (static::$cacheTtl > 0) {
                $isValid = $isValid && (time() - $cacheMtime < static::$cacheTtl);
            }

            if ($isValid) {
                $data = unserialize(file_get_contents($cachePath));
                if (is_array($data)) {
                    static::$staticCache[$key] = $data;
                    static::$isDirty[$key] = false;
                    return;
                }
            }
        }

        // Load từ csv
        static::$staticCache[$key] = static::readFromCsv();
        static::$isDirty[$key] = false;
    }

    protected static function readFromCsv(): array
    {
        $path = static::getFilePath();
        $rows = [];

        if (($handle = fopen($path, 'r')) === false) {
            return [];
        }

        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);
            return [];
        }

        while (($data = fgetcsv($handle)) !== false) {
            if (count($data) === count($headers)) {
                $row = array_combine($headers, $data);
                $rows[] = static::filterColumns($row);
            }
        }

        fclose($handle);
        return $rows;
    }

    /* -----------------------------------------------------------------
     |  Query (chỉ đọc từ bộ nhớ)
     |-----------------------------------------------------------------*/

    public static function query(): QueryBuilder
    {
        return new QueryBuilder(static::class);
    }

    public static function where(string $column, $operator = null, $value = null): QueryBuilder
    {
        return static::query()->where($column, $operator, $value);
    }

    public static function orWhere(string $column, $operator = null, $value = null): QueryBuilder
    {
        return static::query()->orWhere($column, $operator, $value);
    }

    public static function whereIn(string $column, array $values): QueryBuilder
    {
        return static::query()->whereIn($column, $values);
    }

    public function orderBy(string $column, string $direction = 'asc'): QueryBuilder
    {
        return static::query()->orderBy($column, $direction);
    }

    public static function latest(string $column = 'id'): QueryBuilder
    {
        return static::query()->latest($column);
    }

    public static function limit(int $value): QueryBuilder
    {
        return static::query()->limit($value);
    }

    public static function take(int $value): QueryBuilder
    {
        return static::query()->take($value);
    }

    public static function ensureLoadedPublic(): void
    {
        static::ensureLoaded();
    }

    public static function getStaticCache(): array
    {
        static::ensureLoaded();
        return static::$staticCache[static::$file] ?? [];
    }

    public static function all(): array
    {
        return static::query()->get();
    }

    public static function find($id): ?static
    {
        return static::query()->where('id', $id)->first();
    }

    /* -----------------------------------------------------------------
     |  Thao tác ghi (chỉ sửa bộ nhớ)
     |-----------------------------------------------------------------*/

    public function save(): bool
    {
        static::ensureLoaded();

        $key = static::$file;
        $primaryKey = static::$primaryKey;
        $all = &static::$staticCache[$key];

        $this->attributes = static::filterColumns($this->attributes);

        $found = false;

        if (isset($this->attributes[$primaryKey])) {
            foreach ($all as $index => $row) {
                if (($row[$primaryKey] ?? null) == $this->attributes[$primaryKey]) {
                    $all[$index] = $this->attributes;
                    $found = true;
                    break;
                }
            }
        }

        if (!$found) {
            if (!isset($this->attributes[$primaryKey])) {
                $this->attributes[$primaryKey] = static::getNextId($all);
            }

            foreach (static::$defaults as $key => $value) {
                if (!array_key_exists($key, $this->attributes)) {
                    $this->attributes[$key] = $value;
                }
            }

            $all[] = $this->attributes;
        }

        // Đánh dấu dirty
        static::$isDirty[$key] = true;
        static::$dirtyModels[static::class] = true;

        static::registerAutoCommit();

        return true;
    }

    public function delete(): bool
    {
        static::ensureLoaded();

        $key = static::$file;
        $primaryKey = static::$primaryKey;
        $id = $this->attributes[$primaryKey] ?? null;

        static::$staticCache[$key] = array_values(array_filter(
            static::$staticCache[$key],
            fn($row) => ($row[$primaryKey] ?? null) != $id,
        ));

        static::$isDirty[$key] = true;
        static::$dirtyModels[static::class] = true;

        static::registerAutoCommit();

        return true;
    }

    public static function truncate(): bool
    {
        static::ensureLoaded();

        $key = static::$file;

        static::$staticCache[$key] = [];
        static::$isDirty[$key] = true;
        static::$dirtyModels[static::class] = true;

        static::registerAutoCommit();

        return true;
    }

    /* -----------------------------------------------------------------
     |  Commit – ghi xuống đĩa 1 lần
     |-----------------------------------------------------------------*/

    public static function commit(): bool
    {
        $key = static::$file;

        if (!isset(static::$staticCache[$key]) || empty(static::$isDirty[$key])) {
            return true;
        }

        $success = static::writeAll(static::$staticCache[$key]);

        if ($success) {
            static::$isDirty[$key] = false;
            unset(static::$dirtyModels[static::class]);
        }

        return $success;
    }

    public static function rollback(): void
    {
        $key = static::$file;
        unset(static::$staticCache[$key], static::$isDirty[$key]);
        unset(static::$dirtyModels[static::class]);
    }

    public static function isDirty(): bool
    {
        return !empty(static::$isDirty[static::$file]);
    }

    /* -----------------------------------------------------------------
     |  Ghi đĩa thật sự
     |-----------------------------------------------------------------*/

    protected static function writeAll(array $items): bool
    {
        $csvPath = static::getFilePath();
        $headers = !empty(static::$columns)
            ? static::$columns
            : (empty($items) ? [] : array_keys($items[0]));

        if (empty($headers)) {
            file_put_contents($csvPath, '');
            if (static::$useFileCache) {
                file_put_contents(static::getCachePath(), serialize([]));
            }
            return true;
        }

        // 1. Ghi vào file tạm trong cùng thư mục (quan trọng để rename atomic)
        $tempPath = $csvPath . '.tmp.' . uniqid('', true);

        $handle = fopen($tempPath, 'w');
        if ($handle === false) {
            return false;
        }

        // Tăng buffer để giảm số lần system call
        stream_set_write_buffer($handle, static::$writeBufferSize);

        // Ghi header
        fputcsv($handle, $headers);

        // Ghi từng dòng (stream, không gom thành chuỗi lớn)
        foreach ($items as $row) {
            $line = [];
            foreach ($headers as $header) {
                $line[] = $row[$header] ?? '';
            }
            fputcsv($handle, $line);
        }

        fflush($handle);
        fclose($handle);

        // 2. Atomic replace
        if (!rename($tempPath, $csvPath)) {
            // Nếu rename thất bại (hiếm), thử copy + xóa
            if (!copy($tempPath, $csvPath)) {
                @unlink($tempPath);
                return false;
            }
            @unlink($tempPath);
        }

        // 3. Cập nhật file cache (nếu bật)
        if (static::$useFileCache) {
            file_put_contents(static::getCachePath(), serialize($items));
        }

        return true;
    }

    protected static function getNextId(array $items): int
    {
        $max = 0;
        foreach ($items as $row) {
            $id = (int) ($row[static::$primaryKey] ?? 0);
            if ($id > $max) {
                $max = $id;
            }
        }
        return $max + 1;
    }

    /* -----------------------------------------------------------------
     |  Magic
     |-----------------------------------------------------------------*/

    public function __get(string $key)
    {
        return $this->attributes[$key] ?? null;
    }

    public function __set(string $key, $value): void
    {
        if (empty(static::$columns) || in_array($key, static::$columns, true)) {
            $this->attributes[$key] = $value;
        }
    }

    public function toArray(): array
    {
        return $this->attributes;
    }

    public static function getColumns(): array
    {
        return static::$columns;
    }

    public static function clearCache(): void
    {
        $key = static::$file;
        unset(static::$staticCache[$key], static::$isDirty[$key]);

        $cachePath = static::getCachePath();
        if (file_exists($cachePath)) {
            unlink($cachePath);
        }
    }

    public static function registerAutoCommit(): void
    {
        if (static::$shutdownRegistered || !static::$autoCommit) {
            return;
        }

        register_shutdown_function(function () {
            foreach (array_keys(self::$dirtyModels) as $class) {
                // Chỉ commit những class còn bật autoCommit
                if ($class::$autoCommit && !empty($class::$isDirty[$class::$file])) {
                    $class::commit();
                }
            }
        });

        static::$shutdownRegistered = true;
    }

    public static function disableAutoCommit(): void
    {
        static::$autoCommit = false;
    }

    public static function enableAutoCommit(): void
    {
        static::$autoCommit = true;
    }

}
