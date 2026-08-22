<?php

namespace App\Middleware;

use Closure;
use Core\Http\Middleware\MiddlewareInterface;
use Core\Http\Request;
use Core\Http\Response;

class Authenticate implements MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            flash('error', 'Bạn cần đăng nhập để tiếp tục.');
            return redirect(route('login'));
        }

        return $next($request);
    }

}
