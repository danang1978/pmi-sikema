<?php
declare(strict_types=1);

namespace App\Core;

use App\Middleware\RateLimitMiddleware;

class Router
{
    private array $routes = [];

    public function get(string $path, callable|array $handler, array $middlewares = []): void
    {
        $this->add('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, callable|array $handler, array $middlewares = []): void
    {
        $this->add('POST', $path, $handler, $middlewares);
    }

    public function add(string $method, string $path, callable|array $handler, array $middlewares = []): void
    {
        $pattern = preg_replace('#\{([a-zA-Z0-9_]+)\}#', '(?P<$1>[^/]+)', $path);
        $pattern = '#^' . $pattern . '$#';
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'pattern' => $pattern,
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $base = App::basePath();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        $method = strtoupper($method);
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['pattern'], $path, $matches)) {
                $params = [];
                foreach ($matches as $k => $v) {
                    if (is_string($k)) {
                        $params[$k] = urldecode($v);
                    }
                }

                // Always verify CSRF on state-changing requests unless explicitly exempt
                $skipCsrf = in_array('no_csrf', $route['middlewares'], true);
                if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !$skipCsrf) {
                    if (!Csrf::verify()) {
                        if (is_ajax()) {
                            json_response(['success' => false, 'message' => 'Token CSRF tidak valid atau sesi kadaluarsa. Silakan muat ulang halaman.'], 419);
                        }
                        http_response_code(419);
                        die('Token CSRF tidak valid. Silakan kembali dan muat ulang halaman.');
                    }
                }

                foreach ($route['middlewares'] as $mw) {
                    $this->runMiddleware($mw);
                }

                $handler = $route['handler'];
                if (is_array($handler)) {
                    [$class, $action] = $handler;
                    $instance = new $class();
                    $instance->$action(...array_values($params));
                    return;
                }
                $handler(...array_values($params));
                return;
            }
        }

        if (is_ajax()) {
            json_response(['success' => false, 'message' => 'Endpoint tidak ditemukan.'], 404);
        }
        http_response_code(404);
        require dirname(__DIR__) . '/views/errors/404.php';
    }

    private function runMiddleware(string $mw): void
    {
        if ($mw === 'no_csrf') {
            return;
        }
        if ($mw === 'auth') {
            if (!Auth::check()) {
                if (is_ajax()) {
                    json_response(['success' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
                }
                redirect('/login', ['error' => 'Silakan login terlebih dahulu.']);
            }
            return;
        }
        if (str_starts_with($mw, 'perm:')) {
            $perm = substr($mw, 5);
            Rbac::authorize($perm);
            return;
        }
        if (str_starts_with($mw, 'role:')) {
            $roles = explode(',', substr($mw, 5));
            if (!Auth::check() || !Rbac::hasRole($roles)) {
                Rbac::deny('Role Anda tidak diizinkan mengakses halaman ini.');
            }
            return;
        }
        if (str_starts_with($mw, 'rate:')) {
            [$action, $limit, $window] = array_pad(explode(',', substr($mw, 5)), 3, 60);
            RateLimitMiddleware::check((string) $action, (int) $limit, (int) $window);
        }
    }
}
