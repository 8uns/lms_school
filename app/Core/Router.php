<?php

declare(strict_types=1);

namespace App\Core;

use App\Middlewares\CsrfMiddleware;

class Router
{
    private static array $routes = [];

    public static function add(
        string $method,
        string $path,
        string $controller,
        string $function,
        array $middleware = []
    ): void {
        self::$routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'controller' => $controller,
            'function' => $function,
            'middleware' => $middleware,
        ];
    }

    /**
     * Mengambil path request yang kompatibel dengan php -S, Nginx try_files, dan Apache .htaccess.
     */
    public static function currentPath(): string
    {
        if (!empty($_SERVER['PATH_INFO'])) {
            $path = (string) $_SERVER['PATH_INFO'];
        } else {
            $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
            $path = (string) (parse_url($requestUri, PHP_URL_PATH) ?? '/');

            // Hapus prefix subdirektori bila aplikasi dijalankan di subfolder
            $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
            if ($scriptDir !== '/' && $scriptDir !== '.' && str_starts_with($path, $scriptDir)) {
                $path = substr($path, strlen($scriptDir)) ?: '/';
            }
        }

        if ($path !== '/') {
            $path = rtrim($path, '/');
            if ($path === '') {
                $path = '/';
            }
        }

        return $path;
    }

    public static function run(): void
    {
        $path = self::currentPath();
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $pathMatched = false;

        foreach (self::$routes as $route) {
            $pattern = '#^' . $route['path'] . '$#';
            if (preg_match($pattern, $path, $variables)) {
                $pathMatched = true;
                if ($method !== $route['method']) {
                    continue;
                }

                // Wajib verifikasi CSRF otomatis untuk seluruh method yang mengubah state
                if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                    (new CsrfMiddleware())->before();
                }

                foreach ($route['middleware'] as $middleware) {
                    $parts = explode(':', $middleware, 2);
                    $className = $parts[0];
                    $arguments = isset($parts[1]) && $parts[1] !== ''
                        ? array_map('trim', explode(',', $parts[1]))
                        : [];

                    $instance = new $className($arguments);
                    $instance->before();
                }

                $controller = new $route['controller']();
                $function = $route['function'];
                array_shift($variables);
                call_user_func_array([$controller, $function], $variables);

                return;
            }
        }

        if ($pathMatched) {
            http_response_code(405);
            echo '405 - Metode HTTP tidak diizinkan.';
            exit;
        }

        http_response_code(404);
        View::renderPage('errors/404');
        exit;
    }
}
