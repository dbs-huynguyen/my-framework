<?php

namespace App\Middleware;

use Closure;
use Core\Http\Middleware\MiddlewareInterface;
use Core\Http\Request;
use Core\Http\Response;

class RedirectIfAuthenticated implements MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check()) {
            return redirect(route('home'));
        }

        return $next($request);
    }

}
