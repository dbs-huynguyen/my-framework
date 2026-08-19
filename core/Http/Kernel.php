<?php

namespace Core\Http;

use Core\Application;
use Core\Exceptions\Handler;
use Core\Routing\Router;
use Throwable;

class Kernel
{
    protected Application $app;
    protected Router $router;

    /**
     * Global middleware
     */
    public array $middleware = [
        \App\Middleware\TrimStrings::class,
    ];

    public function __construct(Application $app, Router $router)
    {
        $this->app = $app;
        $this->router = $router;
    }

    /**
     * Xử lý request chính
     */
    public function handle(Request $request): Response
    {
        try {
            // Chạy qua Middleware Pipeline
            $response = (new Pipeline())
                ->send($request)
                ->through($this->middleware)
                ->then(function (Request $request) {
                    return $this->router->dispatch($request);
                });

            return $response;
        } catch (\Core\Validation\ValidationException $e) {
            return $e->redirectBack();
        } catch (Throwable $e) {
            return $this->renderException($request, $e);
        }
    }

    protected function renderException(Request $request, Throwable $e): Response
    {
        /** @var Handler $handler */
        $handler = $this->app->make(Handler::class);

        $handler->report($e);

        return $handler->render($request, $e);
    }

}
