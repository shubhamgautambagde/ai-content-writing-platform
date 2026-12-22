<?php
declare(strict_types=1);

namespace App\Services;

use App\Middleware\Admin;
use App\Middleware\Authenticate;
use App\Middleware\Guest;
use App\Middleware\Permission;

class Router
{
    public function __construct(private array $apiRoutes, private array $webRoutes)
    {
    }

    public function dispatch(string $method, string $path): void
    {
        foreach ([$this->apiRoutes, $this->webRoutes] as $routes) {
            foreach ($routes as $route) {
                [$methods, $pattern, $handler, $middlewares] = $route;
                if (!in_array($method, (array)$methods, true)) {
                    continue;
                }
                $regex = preg_replace('#\{(\w+)\}#', '(?<$1>\d+)', $pattern);
                if (preg_match('#^' . $regex . '$#', $path, $matches)) {
                    $params = [];
                    foreach ($matches as $k => $v) {
                        if (is_string($k)) {
                            $params[$k] = (int)$v;
                        }
                    }
                    foreach ($middlewares as $middleware) {
                        $this->runMiddleware($middleware);
                    }
                    [$class, $action] = $handler;
                    (new $class())->$action($params);
                    return;
                }
            }
        }
        Http::abort(404, 'Page not found.');
    }

    private function runMiddleware(string $middleware): void
    {
        if ($middleware === 'auth') {
            Authenticate::handle();
            return;
        }
        if ($middleware === 'guest') {
            Guest::handle();
            return;
        }
        if ($middleware === 'admin') {
            Admin::handle();
            return;
        }
        if (str_starts_with($middleware, 'perm:')) {
            Permission::handle(substr($middleware, 5));
        }
    }
}
