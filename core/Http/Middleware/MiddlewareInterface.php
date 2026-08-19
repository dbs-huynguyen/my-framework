<?php

namespace Core\Http\Middleware;

use Closure;
use Core\Http\Request;
use Core\Http\Response;

interface MiddlewareInterface
{
    /**
     * Xử lý request
     */
    public function handle(Request $request, Closure $next): Response;
}
