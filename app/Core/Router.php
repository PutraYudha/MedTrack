<?php
declare(strict_types=1);

namespace MedTrack\Core;

use MedTrack\Middleware\AuthMiddleware;
use Throwable;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $path, callable $handler, ?array $roles = null): void
    {
        $this->routes[] = [strtoupper($method), $path, $handler, $roles];
    }

    public function get(string $path, callable $handler, ?array $roles = null): void
    {
        $this->add('GET', $path, $handler, $roles);
    }

    public function post(string $path, callable $handler, ?array $roles = null): void
    {
        $this->add('POST', $path, $handler, $roles);
    }

    public function dispatch(): void
    {
        $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        foreach ($this->routes as [$method, $routePath, $handler, $roles]) {
            $parameters = $this->match($routePath, $requestPath);
            if ($parameters === null || $method !== $requestMethod) {
                continue;
            }

            if ($requestMethod === 'POST' && !csrf_is_valid()) {
                http_response_code(419);
                View::render('public/error', ['title' => 'Sesi tidak valid', 'message' => 'Muat ulang halaman, lalu coba lagi.']);
                return;
            }

            try {
                if ($roles !== null) {
                    AuthMiddleware::requireRoles($roles);
                }
                $handler(...array_values($parameters));
            } catch (Throwable $exception) {
                Logger::error('Request handling failed.', [
                    'path' => $requestPath,
                    'method' => $requestMethod,
                    'exception' => get_class($exception),
                    'message' => $exception->getMessage(),
                ]);
                http_response_code(500);
                View::render('public/error', [
                    'title' => 'Terjadi kesalahan',
                    'message' => 'Permintaan belum dapat diproses. Silakan coba lagi.',
                ]);
            }
            return;
        }

        http_response_code(404);
        View::render('public/error', ['title' => 'Halaman tidak ditemukan', 'message' => 'Halaman yang kamu cari tidak tersedia.']);
    }

    private function match(string $routePath, string $requestPath): ?array
    {
        $names = [];
        $quoted = preg_quote($routePath, '#');
        $pattern = preg_replace_callback('/\\\\\{([a-zA-Z_][a-zA-Z0-9_]*)\\\\\}/', static function (array $matches) use (&$names): string {
            $names[] = $matches[1];
            return '([^/]+)';
        }, $quoted);

        if (!preg_match('#^' . $pattern . '$#', $requestPath, $matches)) {
            return null;
        }

        array_shift($matches);
        $parameters = [];
        foreach ($names as $index => $name) {
            $parameters[$name] = rawurldecode($matches[$index] ?? '');
        }

        return $parameters;
    }
}
