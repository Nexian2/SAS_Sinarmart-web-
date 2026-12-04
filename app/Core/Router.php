<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method: string, pattern: string, handler: callable|array, roles: array, guest: bool}> */
    private array $routes = [];

    public function get(string $pattern, callable|array $handler, array $roles = [], bool $guest = false): void
    {
        $this->add('GET', $pattern, $handler, $roles, $guest);
    }

    public function post(string $pattern, callable|array $handler, array $roles = [], bool $guest = false): void
    {
        $this->add('POST', $pattern, $handler, $roles, $guest);
    }

    private function add(string $method, string $pattern, callable|array $handler, array $roles, bool $guest): void
    {
        $this->routes[] = [
            'method'  => $method,
            'pattern' => '/' . trim($pattern, '/'),
            'handler' => $handler,
            'roles'   => $roles,
            'guest'   => $guest,
        ];
    }

    public function dispatch(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = '/' . trim(rawurldecode($path), '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $params = $this->match($route['pattern'], $path);

            if ($params === null) {
                continue;
            }

            $this->handle($route, $params);
            return;
        }

        http_response_code(404);
        View::render('errors.404', ['title' => 'Halaman Tidak Ditemukan'], Auth::check() ? 'app' : 'auth');
    }

    private function match(string $pattern, string $path): ?array
    {
        $regex = preg_replace('#\{[a-zA-Z_][a-zA-Z0-9_]*\}#', '([^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';

        if (!preg_match($regex, $path, $matches)) {
            return null;
        }

        array_shift($matches);

        return array_map('urldecode', $matches);
    }

    private function handle(array $route, array $params): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);

            if (!Csrf::check(is_string($token) ? $token : null)) {
                if ($this->expectsJson()) {
                    $this->json(['ok' => false, 'message' => 'Sesi sudah habis. Muat ulang halaman'], 419);
                    return;
                }

                Flash::add('danger', 'Sesi sudah habis. Coba lagi');
                $this->redirectBack();
                return;
            }
        }

        if ($route['guest']) {
            if (Auth::check()) {
                header('Location: ' . Auth::homePath());
                return;
            }
        } else {
            if (!Auth::check()) {
                if ($this->expectsJson()) {
                    $this->json(['ok' => false, 'message' => 'Sesi sudah berakhir. Login ulang'], 401);
                    return;
                }

                $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? '/';
                Flash::add('warning', 'Login dulu untuk melanjutkan');
                header('Location: ' . url('login'));
                return;
            }

            if ($route['roles'] !== [] && !Auth::hasRole(...$route['roles'])) {
                http_response_code(403);
                View::render('errors.403', ['title' => 'Akses Ditolak']);
                return;
            }
        }

        $handler = $route['handler'];

        if (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = new $class();
            $controller->{$method}(...$params);
            return;
        }

        $handler(...$params);
    }

    private function expectsJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

        return str_contains($accept, 'application/json')
            || strtolower($requestedWith) === 'xmlhttprequest';
    }

    private function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    private function redirectBack(): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? url('dashboard');
        header('Location: ' . $referer);
    }
}