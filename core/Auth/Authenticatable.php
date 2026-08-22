<?php

namespace Core\Auth;

interface Authenticatable
{
    public function getAuthIdentifier(): int|string;
    public function getAuthPassword(): string;

}
