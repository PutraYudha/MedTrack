<?php
declare(strict_types=1);

namespace MedTrack\Core;

final class Request
{
    private function __construct(
        private readonly array $server,
        private readonly array $query,
        private readonly array $post
    ) {
    }

    public static function current(): self
    {
        return new self($_SERVER, $_GET, $_POST);
    }

    public function method(): string
    {
        return strtoupper(is_string($this->server['REQUEST_METHOD'] ?? null) ? $this->server['REQUEST_METHOD'] : 'GET');
    }

    public function path(): string
    {
        $uri = is_string($this->server['REQUEST_URI'] ?? null) ? $this->server['REQUEST_URI'] : '/';
        $path = parse_url($uri, PHP_URL_PATH);
        return is_string($path) && $path !== '' ? $path : '/';
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    public function queryData(): array
    {
        return $this->query;
    }

    public function postData(): array
    {
        return $this->post;
    }

    public function clientIp(): string
    {
        $address = $this->server['REMOTE_ADDR'] ?? null;
        return is_string($address) && filter_var($address, FILTER_VALIDATE_IP) ? $address : '0.0.0.0';
    }

    public function isHttps(): bool
    {
        $https = $this->server['HTTPS'] ?? '';
        return is_string($https) && $https !== '' && strtolower($https) !== 'off';
    }
}
