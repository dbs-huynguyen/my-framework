<?php

namespace Core\Routing;

use Exception;
use ReflectionMethod;
use ReflectionNamedType;
use Core\Http\FormRequest;
use Core\Http\Pipeline;
use Core\Http\Request;
use Core\Http\Response;

class Router
{
    /** @var Route[] */
    protected array $routes = [];

    /** @var array<string, Route> */
    protected array $namedRoutes = [];
    protected array $groupStack = [];

    public function get(string $uri, array|callable|string $action): Route
    {
        return $this->addRoute('GET', $uri, $action);
    }

    public function post(string $uri, array|callable|string $action): Route
    {
        return $this->addRoute('POST', $uri, $action);
    }

    public function patch(string $uri, array|callable|string $action): Route
    {
        return $this->addRoute('PATCH', $uri, $action);
    }

    public function put(string $uri, array|callable|string $action): Route
    {
        return $this->addRoute('PUT', $uri, $action);
    }

    public function delete(string $uri, array|callable|string $action): Route
    {
        return $this->addRoute('DELETE', $uri, $action);
    }

    public function any(string $uri, array|callable|string $action): Route
    {
        return $this->addRoute('ANY', $uri, $action);
    }

    /**
     * Đăng ký route (có hỗ trợ group)
     */
    public function addRoute(string $method, string $uri, array|callable|string $action): Route
    {
        $uri = $this->applyGroupPrefix($uri);
        $uri = '/' . trim($uri, '/');

        // Áp dụng namespace
        $action = $this->applyGroupNamespace($action);

        $route = new Route($method, $uri, $action);

        // Áp dụng middleware từ group
        $groupMiddleware = $this->gatherGroupMiddleware();
        if (!empty($groupMiddleware)) {
            $route->middleware($groupMiddleware);
        }

        // Áp dụng name prefix từ group
        $namePrefix = $this->gatherGroupNamePrefix();
        if ($namePrefix) {
            // sẽ được gắn khi gọi ->name()
            $route->namePrefix = $namePrefix;   // tạm thời lưu
        }

        $this->routes[] = $route;

        return $route;
    }

    /**
     * Nhóm route
     */
    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = array_filter($attributes, function ($value) {
            return $value !== null && $value !== '';
        });

        $callback($this);

        array_pop($this->groupStack);
    }

    protected function applyGroupPrefix(string $uri): string
    {
        $prefix = '';
        foreach ($this->groupStack as $group) {
            if (isset($group['prefix'])) {
                $prefix .= '/' . trim($group['prefix'], '/');
            }
        }

        return $prefix . '/' . trim($uri, '/');
    }

    protected function applyGroupNamespace(array|callable|string $action): array|callable|string
    {
        if (is_callable($action)) {
            return $action;
        }

        $namespace = $this->gatherGroupNamespace();

        // Trường hợp 'UserController@index'
        if (is_string($action) && str_contains($action, '@')) {
            [$controller, $method] = explode('@', $action);
            $controller = $this->prependNamespace($controller, $namespace);
            return [$controller, $method];
        }

        // Trường hợp [UserController::class, 'index']
        if (is_array($action) && count($action) === 2) {
            $action[0] = $this->prependNamespace($action[0], $namespace);
            return $action;
        }

        return $action;
    }

    protected function gatherGroupNamespace(): string
    {
        $namespace = '';
        foreach ($this->groupStack as $group) {
            if (isset($group['namespace'])) {
                $namespace .= '\\' . trim($group['namespace'], '\\');
            }
        }

        return trim($namespace, '\\');
    }

    protected function prependNamespace(string $controller, string $namespace): string
    {
        // Nếu đã là full class thì giữ nguyên
        if (str_contains($controller, '\\') && class_exists($controller)) {
            return $controller;
        }

        // Nếu namespace bắt đầu bằng App\ thì dùng luôn, ngược lại thêm App\Controllers\
        if (str_starts_with($namespace, 'App\\')) {
            return rtrim($namespace, '\\') . '\\' . ltrim($controller, '\\');
        }

        return 'App\\Controllers\\' . trim($namespace, '\\') . '\\' . ltrim($controller, '\\');
    }

    protected function gatherGroupMiddleware(): array
    {
        $middleware = [];
        foreach ($this->groupStack as $group) {
            if (isset($group['middleware'])) {
                $m = is_array($group['middleware']) ? $group['middleware'] : [$group['middleware']];
                $middleware = array_merge($middleware, $m);
            }
        }

        return $middleware;
    }

    protected function gatherGroupNamePrefix(): string
    {
        $prefix = '';
        foreach ($this->groupStack as $group) {
            if (isset($group['as'])) {
                $prefix .= $group['as'];
            }
        }

        return $prefix;
    }

    /**
     * Dispatch request
     */
    public function dispatch(Request $request): Response
    {
        $method = $request->method();
        $path = $request->path();
        $path = '/' . trim($path, '/');
        
        foreach ($this->routes as $route) {
            // Hỗ trợ ANY
            if ($route->method !== 'ANY' && $route->method !== $method) {
                continue;
            }

            $params = $this->match($route->uri, $path);

            if ($params !== false) {
                $route->parameters = $params;

                // Đăng ký named route (nếu có)
                if ($route->name) {
                    $this->namedRoutes[$route->name] = $route;
                }

                return $this->runRoute($route, $request);
            }
        }

        return new Response('<h1>404</h1><p>Page Not Found</p>', 404);
    }

    public function match(string $uri, string $path): array|false
    {
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '([^/]+)', $uri);
        $pattern = '#^' . $pattern . '$#';

        if (!preg_match($pattern, $path, $matches)) {
            return false;
        }

        array_shift($matches);

        preg_match_all('/\{([a-zA-Z_]+)\}/', $uri, $paramNames);
        $paramNames = $paramNames[1] ?? [];

        $params = [];
        foreach ($paramNames as $index => $name) {
            $params[$name] = $matches[$index] ?? null;
        }

        return $params;
    }

    /**
     * Chạy route + middleware của route
     */
    protected function runRoute(Route $route, Request $request): Response
    {
        return (new Pipeline())
            ->send($request)
            ->through($route->getMiddleware())
            ->then(function (Request $request) use ($route) {
                return $this->runAction($route->action, $route->parameters, $request);
            });
    }

    protected function runAction(array|callable|string $action, array $routeParams, Request $request): Response
    {
        if (is_callable($action) && !is_array($action)) {
            $result = $action($request, ...array_values($routeParams));
            return $this->prepareResponse($result);
        }

        if (is_array($action) && count($action) === 2) {
            [$controllerClass, $method] = $action;

            if (!class_exists($controllerClass)) {
                throw new Exception("Controller {$controllerClass} not found.");
            }

            $controller = app()->make($controllerClass);

            if (!method_exists($controller, $method)) {
                throw new Exception("Method {$method} not found in {$controllerClass}.");
            }

            $dependencies = $this->resolveMethodDependencies(
                new ReflectionMethod($controller, $method),
                $request,
                $routeParams,
            );

            $result = $controller->$method(...$dependencies);
            return $this->prepareResponse($result);
        }

        throw new Exception("Invalid route action.");
    }

    protected function resolveMethodDependencies(
        ReflectionMethod $method,
        Request $request,
        array $routeParams,
    ): array {
        $dependencies = [];

        foreach ($method->getParameters() as $parameter) {
            $name = $parameter->getName();
            $type = $parameter->getType();

            if (array_key_exists($name, $routeParams)) {
                $dependencies[] = $routeParams[$name];
                continue;
            }

            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $className = $type->getName();

                if (is_subclass_of($className, Request::class) || $className === Request::class) {
                    if (is_subclass_of($className, FormRequest::class)) {
                        $formRequest = $className::createFrom($request);
                        if (!in_array($request->method(), ['GET', 'HEAD'])) {
                            $formRequest->validate();
                        }
                        $dependencies[] = $formRequest;
                    } else {
                        $dependencies[] = $request;
                    }
                    continue;
                }

                $dependencies[] = app()->make($className);
                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                $dependencies[] = $parameter->getDefaultValue();
                continue;
            }

            throw new Exception("Unable to resolve dependency: \${$name} in {$method->class}::{$method->name}");
        }

        return $dependencies;
    }
    protected function prepareResponse(mixed $result): Response
    {
        if ($result instanceof Response) {
            return $result;
        }

        if (is_string($result)) {
            return new Response($result);
        }

        return new Response((string) $result);
    }

    /**
     * Lấy URL từ named route
     */
    public function route(string $name, array $params = []): string
    {
        foreach ($this->routes as $route) {
            if ($route->name === $name) {
                $uri = $route->uri;

                foreach ($params as $key => $value) {
                    $uri = str_replace('{' . $key . '}', $value, $uri);
                }

                // Xóa param còn thừa (nếu có)
                $uri = preg_replace('/\{[a-zA-Z_]+\}/', '', $uri);

                return $uri;
            }
        }

        throw new Exception("Route [{$name}] not defined.");
    }

    public function getRoutes(): array
    {
        return $this->routes;
    }

}
