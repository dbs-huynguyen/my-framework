<?php

namespace Core\Http\Client;

use RuntimeException;

class PendingRequest
{
    protected array $headers = [];
    protected array $query = [];
    protected mixed $body = null;
    protected string $bodyFormat = 'json';
    protected int $timeout = 30;
    protected bool $httpErrors = false;

    public function withHeaders(array $headers): static
    {
        $this->headers = array_merge($this->headers, $headers);
        return $this;
    }

    public function withToken(string $token, string $type = 'Bearer'): static
    {
        return $this->withHeaders([
            'Authorization' => $type . ' ' . $token,
        ]);
    }

    public function acceptJson(): static
    {
        return $this->withHeaders(['Accept' => 'application/json']);
    }

    public function contentType(string $type): static
    {
        return $this->withHeaders(['Content-Type' => $type]);
    }

    public function timeout(int $seconds): static
    {
        $this->timeout = $seconds;
        return $this;
    }

    public function withQuery(array $query): static
    {
        $this->query = array_merge($this->query, $query);
        return $this;
    }

    public function asJson(): static
    {
        $this->bodyFormat = 'json';
        return $this->contentType('application/json');
    }

    public function asForm(): static
    {
        $this->bodyFormat = 'form';
        return $this->contentType('application/x-www-form-urlencoded');
    }

    // ==================== METHODS ====================

    public function get(string $url, array $query = []): Response
    {
        return $this->send('GET', $url, ['query' => $query]);
    }

    public function post(string $url, array|string $data = []): Response
    {
        return $this->send('POST', $url, ['body' => $data]);
    }

    public function put(string $url, array|string $data = []): Response
    {
        return $this->send('PUT', $url, ['body' => $data]);
    }

    public function patch(string $url, array|string $data = []): Response
    {
        return $this->send('PATCH', $url, ['body' => $data]);
    }

    public function delete(string $url, array|string $data = []): Response
    {
        return $this->send('DELETE', $url, ['body' => $data]);
    }

    // ==================== CORE SEND ====================

    public function send(string $method, string $url, array $options = []): Response
    {
        $query = array_merge($this->query, $options['query'] ?? []);
        if (!empty($query)) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
        }

        $body = $options['body'] ?? $this->body;
        $payload = null;

        if ($body !== null) {
            if ($this->bodyFormat === 'json' && is_array($body)) {
                $payload = json_encode($body);
                $this->headers['Content-Type'] ??= 'application/json';
            } elseif ($this->bodyFormat === 'form' && is_array($body)) {
                $payload = http_build_query($body);
                $this->headers['Content-Type'] ??= 'application/x-www-form-urlencoded';
            } else {
                $payload = is_string($body) ? $body : json_encode($body);
            }
        }

        $ch = curl_init();

        $curlHeaders = [];
        foreach ($this->headers as $key => $value) {
            $curlHeaders[] = $key . ':' . $value;
        }

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $curlHeaders,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HEADER => true,
        ]);

        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }

        $response = curl_exec($ch);

        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException('HTTP Client Error: ' . $error);
        }

        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        $rawHeaders = substr($response, 0, $headerSize);
        $body = substr($response, $headerSize);

        curl_close($ch);

        $headers = $this->parseHeaders($rawHeaders);

        return new Response($statusCode, $body, $headers);
    }

    protected function parseHeaders(string $raw): array
    {
        $headers = [];
        $lines = explode('\r\n', $raw);

        foreach ($lines as $line) {
            if (str_contains($line, ':')) {
                [$key, $value] = explode(':', $line, 2);
                $headers[trim($key)] = trim($value);
            }
        }

        return $headers;
    }

}
