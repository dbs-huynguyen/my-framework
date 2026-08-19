<?php

namespace Core\Routing;

use Closure;

class Route
{
    public string $method;
    public string $uri;
    public array|string|Closure $action;
    public ?string $namePrefix = null;
    public ?string $name = null;
    public array $middleware = [];
    public array $parameters = [];

    public function __construct(string $method, string $uri, array|string|callable $action)
    {
        $this->method = strtoupper($method);
        $this->uri = $uri;
        $this->action = $action;
    }

    public function name(string $name): static
    {
        $prefix = $this->namePrefix ?? '';
        $this->name = $prefix . $name;
        return $this;
    }

    public function middleware(string|array $middleware): static
    {
        $list = is_array($middleware) ? $middleware : [$middleware];

        $aliases = config('middleware.aliases', []);
        $groups = config('middleware.groups', []);

        foreach ($list as $item) {
            // 1. Nếu là group (vd: 'web', 'api')
            if (is_string($item) && isset($groups[$item])) {
                foreach ($groups[$item] as $groupMiddleware) {
                    $this->middleware[] = $groupMiddleware;
                }
                continue;
            }

            // 2. Nếu là alias
            if (is_string($item) && isset($aliases[$item])) {
                $this->middleware[] = $aliases[$item];
                continue;
            }

            // 3. Class bình thường
            $this->middleware[] = $item;
        }

        // Loại bỏ trùng lặp
        $this->middleware = array_unique($this->middleware);

        return $this;
    }

    public function getMiddleware(): array
    {
        return $this->middleware;
    }

}
