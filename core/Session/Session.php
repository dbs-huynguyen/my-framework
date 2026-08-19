<?php

namespace Core\Session;

class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Quan trọng: age flash ngay khi bắt đầu request mới
        self::ageFlashData();

        // Tạo CSRF token nếu chưa có
        self::generateCsrfToken();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Flash dữ liệu → đưa vào túi "new"
     */
    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash']['new'][$key] = $value;
    }

    /**
     * Đọc và xóa 1 key flash (ít dùng)
     */
    public static function getFlash(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION['_flash']['old'][$key] ?? $default;
        unset($_SESSION['_flash']['old'][$key]);
        return $value;
    }

    /**
     * Đọc flash (từ túi "old") – không xóa
     */
    public static function peekFlash(string $key, mixed $default = null): mixed
    {
        return $_SESSION['_flash']['old'][$key] ?? $default;
    }

    public static function hasFlash(string $key): bool
    {
        return isset($_SESSION['_flash']['old'][$key]);
    }

    /**
     * Chuyển flash "new" → "old" và xóa "old" cũ
     * Gọi ở đầu mỗi request
     */
    protected static function ageFlashData(): void
    {
        // Lấy dữ liệu vừa flash ở request trước
        $new = $_SESSION['_flash']['new'] ?? [];

        // Xóa toàn bộ flash cũ
        unset($_SESSION['_flash']);

        // Đưa "new" thành "old" để request hiện tại đọc được
        if (!empty($new)) {
            $_SESSION['_flash']['old'] = $new;
        }

        // Chuẩn bị túi "new" trống cho request hiện tại
        $_SESSION['_flash']['new'] = [];
    }

    /**
     * Xóa toàn bộ flash (dùng khi cần)
     */
    public static function clearFlash(): void
    {
        unset($_SESSION['_flash']);
    }

    public static function allFlash(): array
    {
        return $_SESSION['_flash']['old'] ?? [];
    }

    protected static function generateCsrfToken(): void
    {
        if (!isset($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public static function token(): string
    {
        return $_SESSION['_csrf_token'] ?? '';
    }

}
