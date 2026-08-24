<?php

namespace App\Models\Csv;

use Core\Auth\Authenticatable;
use Core\Csv\Model;

class User extends Model implements Authenticatable
{
    protected static string $file = 'users';
    protected static string $primaryKey = 'id';
    protected static int $cacheTtl = 300; // Hết hạn sau 5 phút
    protected static array $columns = ['id', 'name', 'email', 'password'];

    public function getAuthIdentifier(): int|string
    {
        return $this->attributes['id'];
    }

    public function getAuthPassword(): string
    {
        return $this->attributes['password'];
    }

    public function toArray(): array
    {
        $data = parent::toArray();
        unset($data['password']);
        return $data;
    }

    public static function create(array $attributes): static
    {
        if (isset($attributes['password'])) {
            $attributes['password'] = password_hash($attributes['password'], PASSWORD_DEFAULT);
        }

        return new static($attributes);
    }
}
