<?php

namespace App\Models\Csv;

use Core\Auth\Authenticatable;
use Core\Csv\Model;

class User extends Model implements Authenticatable
{
    protected static string $primaryKey = 'id';
    protected static string $file = 'users';
    protected static int $cacheTtl = 300; // Hết hạn sau 5 phút

    public function getAuthIdentifier(): int|string
    {
        return $this->attributes['id'];
    }

    public function getAuthPassword(): string
    {
        return $this->attributes['password'];
    }

    public function __get(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    public function toArray(): array
    {
        $data = $this->attributes;
        unset($data['password']);
        return $data;
    }

}
