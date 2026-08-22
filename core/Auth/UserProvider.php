<?php

namespace Core\Auth;

interface UserProvider
{
    public function retrieveById(int|string $id): ?Authenticatable;
    public function retrieveByCredentials(array $credentials): ?Authenticatable;
    public function validateCredentials(Authenticatable $user, array $credentials): bool;

}
