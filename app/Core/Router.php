<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Router
{
    /** @var array<int, string> */
    private array $globalMiddleware = [];

    /** @var array<string, array<int, array{pattern: string, handler: array{0: class-string, 1: string}, middleware: array<int, string>}>> */
    private array $routes = [
        'GET' => [],
        'POST' => [],
        'DELETE' => [],
    ];

    public function addGlobalMiddleware(string $middlewareClass): void
    {
        $this->globalMiddleware[] = $middlewareClass;
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param array<int, string> $middleware
     */
    public function get(string $pattern, array $handler, array $middleware = []): void
    {
        $this->addRoute('GET', $pattern, $handler, $middleware);
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param array<int, string> $middleware
     */
    public function post(string $pattern, array $handler, array $middleware = []): void
    {
        $this->addRoute('POST', $pattern, $handler, $middleware);
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param array<int, string> $middleware
     */
    public function delete(string $pattern, array $handler, array $middleware = []): void
    {
        $this->addRoute('DELETE', $pattern, $handler, $middleware);
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->globalMiddleware as $middlewareClass) {
            if (!$this->runMiddleware($middlewareClass, $request)) {
                return;
            }
        }

        $methodRoutes = $this->routes[$method] ?? [];
        foreach ($methodRoutes as $route) {
            $params = $this->match($route['pattern'], $path);
            if ($params === null) {
                continue;
            }

            foreach ($route['middleware'] as $middlewareClass) {
                if (!$this->runMiddleware($middlewareClass, $request)) {
                    return;
                }
            }

            [$controllerClass, $action] = $route['handler'];
            if (!class_exists($controllerClass) || !method_exists($controllerClass, $action)) {
                throw new RuntimeException('Route handler not found: ' . $controllerClass . '::' . $action);
            }

            $controller = new $controllerClass();
            $controller->$action($request, ...array_values($params));
            return;
        }

        $this->renderNotFound($request);
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param array<int, string> $middleware
     */
    private function addRoute(string $method, string $pattern, array $handler, array $middleware): void
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized === '//') {
            $normalized = '/';
        }

        $this->routes[$method][] = [
            'pattern' => $normalized,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    /**
     * @return array<string, string>|null
     */
    private function match(string $pattern, string $path): ?array
    {
        if ($pattern === $path) {
            return [];
        }

        $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $pattern);
        if ($regex === null) {
            return null;
        }

        $regex = '#^' . $regex . '$#';
        if (preg_match($regex, $path, $matches) !== 1) {
            return null;
        }

        $params = [];
        foreach ($matches as $key => $value) {
            if (is_string($key)) {
                $params[$key] = urldecode($value);
            }
        }

        return $params;
    }

    private function runMiddleware(string $middlewareClass, Request $request): bool
    {
        if (!class_exists($middlewareClass)) {
            throw new RuntimeException('Middleware not found: ' . $middlewareClass);
        }

        $middleware = new $middlewareClass();

        return (bool) $middleware->handle($request);
    }

    private function renderNotFound(Request $request): void
    {
        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => 'Recurso no encontrado.',
            ], 404);
            return;
        }

        View::render('errors/404', [
            'pageTitle' => 'Página no encontrada',
        ], 'layouts/main', 404);
    }
}
