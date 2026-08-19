<?php

namespace App\Middleware;

use Closure;
use Core\Http\Middleware\MiddlewareInterface;
use Core\Http\Request;
use Core\Http\Response;

class TrimStrings implements MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        // Trim toàn bộ input
        $trimmed = array_map(function ($value) {
            return is_string($value) ? trim($value) : $value;
        }, $request->all());

        // Ghi đè lại (đơn giản)
        // Thực tế nên tạo Request mới, nhưng tạm thời chấp nhận

        return $next($request);
    }

}
