<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Core
 * @brief    Core component for Router.
 */
namespace App\Core;

use RuntimeException;

class Router
{
    private App $app;
    private array $routes = [];
    private $notFoundHandler;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public function get(string $path, $handler): self
    {
        return $this->add(['GET'], $path, $handler);
    }

    public function post(string $path, $handler): self
    {
        return $this->add(['POST'], $path, $handler);
    }

    public function put(string $path, $handler): self
    {
        return $this->add(['PUT'], $path, $handler);
    }

    public function delete(string $path, $handler): self
    {
        return $this->add(['DELETE'], $path, $handler);
    }

    public function match(array $methods, string $path, $handler): self
    {
        return $this->add($methods, $path, $handler);
    }

    public function setNotFound($handler): void
    {
        $this->notFoundHandler = $handler;
    }

    public function dispatch(string $method, string $uri): void
    {
        $uri = '/' . trim($uri, '/');
        if ($uri !== '/' && str_ends_with($uri, '/')) {
            $uri = rtrim($uri, '/');
        }

        foreach ($this->routes as $route) {
            if (!in_array($method, $route['methods'], true)) {
                continue;
            }

            if (preg_match($route['pattern'], $uri, $matches)) {
                $params = [];
                foreach ($route['parameters'] as $name) {
                    $params[] = $matches[$name] ?? null;
                }
                $this->invoke($route['handler'], $params);
                return;
            }
        }

        $this->handleNotFound();
    }

    private function add(array $methods, string $path, $handler): self
    {
        $methods = array_map('strtoupper', $methods);
        $pattern = $this->compilePath($path, $paramNames);

        $this->routes[] = [
            'methods' => $methods,
            'pattern' => $pattern,
            'parameters' => $paramNames,
            'handler' => $handler,
        ];

        return $this;
    }

    private function compilePath(string $path, ?array &$paramNames = []): string
    {
        $paramNames = [];
        $path = '/' . trim($path, '/');
        if ($path === '//') {
            $path = '/';
        }

        $pattern = preg_replace_callback('#\{([a-zA-Z_][a-zA-Z0-9_-]*)\}#', function ($matches) use (&$paramNames) {
            $paramNames[] = $matches[1];
            return '(?P<' . $matches[1] . '>[^/]+)';
        }, $path);

        return '#^' . $pattern . '$#';
    }

    private function invoke($handler, array $params): void
    {
        if (is_callable($handler)) {
            $handler(...$params);
            return;
        }

        if (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;
            if (is_string($class)) {
                $controller = $this->app->resolve($class);
            } else {
                $controller = $class;
            }

            if (!method_exists($controller, $method)) {
                throw new RuntimeException("Controller method {$method} not found on " . get_class($controller));
            }

            $controller->{$method}(...$params);
            return;
        }

        throw new RuntimeException('Invalid route handler.');
    }

    private function handleNotFound(): void
    {
        if ($this->notFoundHandler) {
            $this->invoke($this->notFoundHandler, []);
            return;
        }

        http_response_code(404);
        echo '<h1>404 Not Found</h1>';
    }
}
