<?php

namespace App\Providers;

use App\Models\Database\User;
use Core\Auth\Authenticatable;
use Core\Auth\UserProvider;

class DatabaseUserProvider implements UserProvider
{
    public function retrieveById(int|string $id): ?Authenticatable
    {
        $user = User::find($id);
        return $user instanceof Authenticatable ? $user : null;
    }

    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        $email = $credentials['email'] ?? null;
        if (!$email) {
            return null;
        }

        $user = User::where('email', $email)->first();
        return $user instanceof Authenticatable ? $user : null;
    }

    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        $password = $credentials['password'] ?? '';
        return password_verify($password, $user->getAuthPassword());
    }

}
