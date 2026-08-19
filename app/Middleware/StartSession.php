<?php

namespace App\Middleware;

use Closure;
use Core\Http\Middleware\MiddlewareInterface;
use Core\Http\Request;
use Core\Http\Response;
use Core\Session\Session;

class StartSession implements MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        // Bắt đầu session + age flash data + tạo CSRF token
        Session::start();

        /** @var Response $response */
        $response = $next($request);

        // Có thể thêm logic sau khi response được tạo (vd: save session)
        // Hiện tại session của PHP tự động lưu khi script kết thúc

        return $response;
    }

}
