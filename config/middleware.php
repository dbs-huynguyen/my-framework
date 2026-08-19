<?php

return [
    'aliases' => [
        'auth' => \App\Middleware\Authenticate::class,
        'guest' => \App\Middleware\RedirectIfAuthenticated::class,
        'admin' => \App\Middleware\AdminMiddleware::class,
    ],
    'groups' => [
        'web' => [
            \App\Middleware\StartSession::class,
            \App\Middleware\VerifyCsrfToken::class,
        ],
        'api' => [],
    ],
];