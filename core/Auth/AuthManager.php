<?php

namespace Core\Auth;

use Core\Session\Session;

class AuthManager
{
    protected UserProvider $provider;
    protected ?Authenticatable $user = null;

    public function __construct(UserProvider $provider)
    {
        $this->provider = $provider;
    }

    public function attempt(array $crendentials): bool
    {
        $user = $this->provider->retrieveByCredentials($crendentials);
        if (!$user) {
            return false;
        }

        if (!$this->provider->validateCredentials($user, $crendentials)) {
            return false;
        }

        $this->login($user);
        return true;
    }

    public function login(Authenticatable $user): void
    {
        Session::set('auth_user_id', $user->getAuthIdentifier());
        $this->user = $user;
    }

    public function logout(): void
    {
        Session::forget('auth_user_id');
        $this->user = null;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function user(): ?Authenticatable
    {
        if ($this->user !== null) {
            return $this->user;
        }

        $id = Session::get('auth_user_id');
        if (!$id) {
            return null;
        }

        $this->user = $this->provider->retrieveById($id);
        return $this->user;
    }

    public function id(): int|string|null
    {
        $user = $this->user();
        return $user?->getAuthIdentifier();
    }

}
