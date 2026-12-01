<?php

declare(strict_types=1);

namespace Kenthu\Http;

use Kenthu\Core\Container;
use RuntimeException;

/**
 * Fluent HTTP Router with groups, dynamic {params}, and middleware.
 */
final class Router
{
    /** @var list<array{method: string, path: string, handler: callable|array{0: class-string, 1: string}, middleware: list<class-string<MiddlewareInterface>>}> */
    private array $routes = [];

    private string $prefix = '';

    /** @var list<class-string<MiddlewareInterface>> */
    private array $groupMiddleware = [];

    public function __construct(private readonly Container $container)
    {
    }

    /** @param callable|array{0: class-string, 1: string} $handler */
    public function get(string $path, callable|array $handler): self
    {
        return $this->add('GET', $path, $handler);
    }

    /** @param callable|array{0: class-string, 1: string} $handler */
    public function post(string $path, callable|array $handler): self
    {
        return $this->add('POST', $path, $handler);
    }

    /** @param callable|array{0: class-string, 1: string} $handler */
    public function put(string $path, callable|array $handler): self
    {
        return $this->add('PUT', $path, $handler);
    }

    /** @param callable|array{0: class-string, 1: string} $handler */
    public function delete(string $path, callable|array $handler): self
    {
        return $this->add('DELETE', $path, $handler);
    }

    /**
     * Register RESTful resource routes (index, store, show, update, destroy).
     *
     * @param class-string $controller
     */
    public function resource(string $path, string $controller): void
    {
        $base = '/' . trim($path, '/');
        $this->get($base, [$controller, 'index']);
        $this->post($base, [$controller, 'store']);
        $this->get("{$base}/{id}", [$controller, 'show']);
        $this->put("{$base}/{id}", [$controller, 'update']);
        $this->delete("{$base}/{id}", [$controller, 'destroy']);
    }

    /**
     * @param array{prefix?: string, middleware?: list<class-string<MiddlewareInterface>>} $attrs
     */
    public function group(array $attrs, callable $callback): void
    {
        $prevPrefix = $this->prefix;
        $prevMiddleware = $this->groupMiddleware;

        $this->prefix = rtrim($prevPrefix . '/' . trim($attrs['prefix'] ?? '', '/'), '/');
        $this->groupMiddleware = array_merge($prevMiddleware, $attrs['middleware'] ?? []);

        $callback($this);

        $this->prefix = $prevPrefix;
        $this->groupMiddleware = $prevMiddleware;
    }

    /** @return list<array{method: string, path: string, handler: callable|array{0: class-string, 1: string}, middleware: list<class-string<MiddlewareInterface>>}> */
    public function routes(): array
    {
        return $this->routes;
    }

    public function dispatch(Request $request): Response
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method) {
                continue;
            }

            $params = $this->match($route['path'], $request->path);
            if ($params === null) {
                continue;
            }

            $req = $request->withRouteParams($params);
            $coreHandler = fn (Request $r): Response => $this->invoke($route['handler'], $r);

            $pipeline = array_reduce(
                array_reverse($route['middleware']),
                fn (callable $next, string $mw) => fn (Request $r): Response => $this->container->make($mw)->handle($r, $next),
                $coreHandler
            );

            return $pipeline($req);
        }

        throw new RuntimeException("Route [{$request->method} {$request->path}] not found.", 404);
    }

    /** @param callable|array{0: class-string, 1: string} $handler */
    private function add(string $method, string $path, callable|array $handler): self
    {
        $fullPath = '/' . trim($this->prefix . '/' . trim($path, '/'), '/');
        $this->routes[] = [
            'method' => $method,
            'path' => $fullPath === '' ? '/' : $fullPath,
            'handler' => $handler,
            'middleware' => $this->groupMiddleware,
        ];
        return $this;
    }

    /** @return array<string, string>|null */
    private function match(string $routePath, string $requestPath): ?array
    {
        $pattern = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $routePath);
        if ($pattern === null) {
            return null;
        }

        if (preg_match('#^' . $pattern . '$#', $requestPath, $matches) !== 1) {
            return null;
        }

        return array_filter($matches, fn ($k) => is_string($k), ARRAY_FILTER_USE_KEY);
    }

    /** @param callable|array{0: class-string, 1: string} $handler */
    private function invoke(callable|array $handler, Request $request): Response
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = $this->container->make($class);
            $result = $controller->$method($request);
        } else {
            $result = $handler($request);
        }

        if ($result instanceof Response) {
            return $result;
        }

        return is_array($result) ? Response::json($result) : Response::html((string) $result);
    }
}
