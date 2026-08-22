<?php

namespace Core\Http;

class Request
{
    public function __construct(
        public readonly array $query = [],
        public readonly array $request = [],
        public readonly array $server = [],
        public readonly array $cookies = [],
        public readonly array $files = [],
        public readonly ?string $content = null,
    ) {
    }

    public static function capture(): static
    {
        return new static(
            query: $_GET,
            request: $_POST,
            server: $_SERVER,
            cookies: $_COOKIE,
            files: $_FILES,
            content: file_get_contents('php://input') ?: null,
        );
    }

    public function method(): string
    {
        $method = strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');

        // Method spoofing: chỉ cho phép khi request thật sự là POST
        if ($method === 'POST') {
            $spoofed = $this->input('_method') ?? $this->header('X-HTTP-Method-Override');

            if ($spoofed) {
                $spoofed = strtoupper($spoofed);
                if (in_array($spoofed, ['PUT', 'PATCH', 'DELETE'])) {
                    return $spoofed;
                }
            }
        }

        return $method;
    }

    public function uri(): string
    {
        $uri = $this->server['REQUEST_URI'] ?? '/';
        $position = strpos($uri, '?');

        if ($position !== false) {
            $uri = substr($uri, 0, $position);
        }

        return rawurldecode($uri);
    }

    public function path(): string
    {
        return parse_url($this->uri(), PHP_URL_PATH) ?: '/';
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->request[$key] ?? $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->request);
    }

    public function header(string $key, mixed $default = null): mixed
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $key));
        return $this->server[$key] ?? $default;
    }

}
