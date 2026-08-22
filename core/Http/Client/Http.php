<?php

namespace Core\Http\Client;

class Http
{
    public static function withHeaders(array $headers): PendingRequest
    {
        return (new PendingRequest())->withHeaders($headers);
    }

    public static function withToken(string $token, string $type = 'Bearer'): PendingRequest
    {
        return (new PendingRequest())->withToken($token, $type);
    }

    public static function timeout(int $seconds): PendingRequest
    {
        return (new PendingRequest())->timeout($seconds);
    }

    public static function acceptJson(): PendingRequest
    {
        return (new PendingRequest())->acceptJson();
    }

    public static function asJson(): PendingRequest
    {
        return (new PendingRequest())->asJson();
    }

    public static function asForm(): PendingRequest
    {
        return (new PendingRequest())->asForm();
    }

    public static function get(string $url, array $query = []): Response
    {
        return (new PendingRequest())->get($url, $query);
    }

    public static function post(string $url, array|string $data = []): Response
    {
        return (new PendingRequest())->post($url, $data);
    }

    public static function put(string $url, array|string $data = []): Response
    {
        return (new PendingRequest())->put($url, $data);
    }

    public static function patch(string $url, array|string $data = []): Response
    {
        return (new PendingRequest())->patch($url, $data);
    }

    public static function delete(string $url, array|string $data = []): Response
    {
        return (new PendingRequest())->delete($url, $data);
    }

}
