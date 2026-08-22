<?php

use Core\Auth\AuthManager;
use Core\Http\Client\PendingRequest;
use Core\Http\Response;
use Core\Routing\Router;
use Core\Session\Session;
use Core\Support\Config;
use Core\Support\Env;
use Core\Validation\Validator;
use Core\View\View;

if (!function_exists('app')) {
    function app(?string $abstract = null)
    {
        global $app;

        if (!$app) {
            throw new RuntimeException("Application has not been bootstrapped.");
        }

        if (is_null($abstract)) {
            return $app;
        }

        return $app->make($abstract);
    }
}

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return Env::get($key, $default);
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}

if (!function_exists('view')) {
    function view(string $view, array $data = []): Response
    {
        /** @var View $viewEngine */
        $viewEngine = app(View::class);
        $content = $viewEngine->render($view, $data);
        $response = new Response($content);
        $response->header('Content-Type', 'text/html; charset=utf-8');
        return $response;
    }
}

if (!function_exists('session')) {
    function session(string $key = null, mixed $default = null): mixed
    {
        if (is_null($key)) {
            return Session::class;
        }
        return Session::get($key, $default);
    }
}

if (!function_exists('flash')) {
    function flash(string $key, mixed $value = null): mixed
    {
        if (is_null($value)) {
            return Session::getFlash($key);
        }
        Session::flash($key, $value);
        return null;
    }
}

if (!function_exists('redirect')) {
    function redirect(string $url, int $status = 302): Response
    {
        $response = new Response('', $status);
        $response->header('Location', $url);
        return $response;
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = null): mixed
    {
        $old = Session::peekFlash('_old_input') ?? [];
        return $old[$key] ?? $default;
    }
}

if (!function_exists('validator')) {
    function validator(array $data, array $rules, array $messages = [], array $attributes = []): Validator
    {
        return Validator::make($data, $rules, $messages, $attributes);
    }
}

if (!function_exists('validate')) {
    function validate(array $data, array $rules, array $messages = [], array $attributes = []): array
    {
        $validator = validator($data, $rules, $messages, $attributes);
        return $validator->validated();
    }
}

if (!function_exists('errors')) {
    function errors(?string $field = null): mixed
    {
        $errors = Session::peekFlash('errors') ?? [];

        if (is_null($field)) {
            return $errors;
        }

        return $errors[$field] ?? [];
    }
}

if (!function_exists('has_error')) {
    function has_error(string $field): bool
    {
        $errors = Session::peekFlash('errors') ?? [];
        $fieldError = $errors[$field] ?? [];
        return !empty($fieldError);
    }
}

if (!function_exists('dd')) {
    function dd(mixed $value): void
    {
        echo '<pre>';
        var_dump($value);
        echo '</pre>';
        exit;
    }
}

if (!function_exists('dump')) {
    function dump(mixed $value): void
    {
        echo '<pre>';
        var_dump($value);
        echo '</pre>';
    }
}

if (!function_exists('route')) {
    function route(string $name, array $params = []): string
    {
        /** @var Router $route */
        $route = app(Router::class);
        return $route->route($name, $params);
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Session::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        $token = csrf_token();
        return '<input type="hidden" name="_token" value="' . htmlspecialchars($token) . '" />';
    }
}

if (!function_exists('method_field')) {
    function method_field(string $method): string
    {
        $method = strtoupper($method);
        return '<input type="hidden" name="_method" value="' . htmlspecialchars($method) . '" />';
    }
}

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        return app()->basePath($path);
    }
}

if (!function_exists('auth')) {
    function auth(): AuthManager
    {
        return app(AuthManager::class);
    }
}

if (!function_exists('http')) {
    function http(): PendingRequest
    {
        return new PendingRequest();
    }
}
