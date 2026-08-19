<?php

namespace Core;

use Core\Http\Response;
use Core\View\View;

abstract class Controller
{
    /**
     * Render view và trả về Response
     */
    protected function view(string $view, array $data = [], int $status = 200): Response
    {
        /** @var View @viewEngine */
        $viewEngine = app(View::class);

        $content = $viewEngine->render($view, $data);

        $response = new Response($content, $status);
        $response->header('Content-Type', 'text/html; charset=utf-8');

        return $response;
    }

    /**
     * Trả về JSON (tiện cho API sau này)
     */
    protected function json(mixed $data, int $status = 200): Response
    {
        $response = new Response(json_encode($data, JSON_UNESCAPED_UNICODE), $status);
        $response->header('Content-Type', 'application/json');

        return $response;
    }

    /**
     * Redirect đơn giản
     */
    public function redirect(string $url, int $status = 302): Response
    {
        $response = new Response('', $status);
        $response->header('Location', $url);

        return $response;
    }

}
