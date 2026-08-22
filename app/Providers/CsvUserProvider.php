<?php

namespace App\Providers;

use App\Models\Csv\User;
use Core\Auth\Authenticatable;
use Core\Auth\UserProvider;

class CsvUserProvider implements UserProvider
{
    public function retrieveById(int|string $id): ?Authenticatable
    {
        return User::find($id);
    }

    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        $email = $credentials['email'] ?? null;
        if (!$email) {
            return null;
        }

        foreach (User::all() as $user) {
            if ($user['email'] === $email) {
                return $user;
            }
        }

        return null;
    }

    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        $password = $credentials['password'] ?? '';
        return password_verify($password, $user->getAuthPassword());
    }

}
