<?php

namespace App\Models\Database;

use Core\Auth\Authenticatable;
use Core\Database\Model;

class User extends Model implements Authenticatable
{
    protected static string $table = 'users';

    public function getAuthIdentifier(): int|string
    {
        return $this->id;
    }

    public function getAuthPassword(): string
    {
        return $this->password;
    }

    public function toArray(): array
    {
        $array = parent::toArray();
        unset($array['password']);
        return $array;
    }

    public static function create(array $attributes): static
    {
        if (isset($attributes['password'])) {
            $attributes['password'] = password_hash($attributes['password'], PASSWORD_DEFAULT);
        }

        return parent::create($attributes);
    }

}
