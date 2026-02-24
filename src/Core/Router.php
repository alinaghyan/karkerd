<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<string, array<string, array{0: class-string, 1: string}>> */
    private array $routes = [];

    public function __construct(private readonly Container $container) {}

    public function get(string $path, string $controllerClass, string $method): void
    {
        $this->routes['GET'][$path] = [$controllerClass, $method];
    }

    public function post(string $path, string $controllerClass, string $method): void
    {
        $this->routes['POST'][$path] = [$controllerClass, $method];
    }

    public function dispatch(Request $request): void
    {
        $handler = $this->routes[$request->method][$request->path] ?? null;
        if ($handler === null) {
            http_response_code(404);
            echo '404';
            return;
        }

        [$controllerClass, $method] = $handler;
        $controller = new $controllerClass($this->container);
        $controller->$method($request);
    }
}

