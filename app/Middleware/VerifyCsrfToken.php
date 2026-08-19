<?php

namespace App\Middleware;

use Closure;
use Core\Http\Middleware\MiddlewareInterface;
use Core\Http\Request;
use Core\Http\Response;
use Core\Session\Session;

class VerifyCsrfToken implements MiddlewareInterface
{
    /**
     * Các URI được loại trừ khỏi CSRF (vd: webhook)
     */
    protected array $except = [];

    public function handle(Request $request, Closure $next): Response
    {
        if (
            $this->isReading($request) ||
            $this->inExceptArray($request) ||
            $this->tokensMatch($request)
        ) {
            return $next($request);
        }

        return new Response('<h1>419 - CSRF token mismatch.</h1>', 419);
    }

    protected function isReading(Request $request): bool
    {
        return in_array($request->method(), ['HEAD', 'GET', 'OPTIONS']);
    }

    protected function tokensMatch(Request $request): bool
    {
        $token = $request->input('_token')
            ?? $request->header('X-CSRF-TOKEN')
            ?? $request->header('X-XSRF-TOKEN');

        $sessionToken = Session::get('_csrf_token');

        return is_string($token) && is_string($sessionToken) && hash_equals($sessionToken, $token);
    }

    protected function inExceptArray(Request $request): bool
    {
        $path = trim($request->path(), '/');

        foreach ($this->except as $except) {
            $except = trim($except, '/');
            if (
                $except === $path ||
                (str_ends_with($except, '*') && str_starts_with($path, rtrim($except, '*')))
            ) {
                return true;
            }
        }

        return false;
    }

}
