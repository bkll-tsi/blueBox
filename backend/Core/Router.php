<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use ReflectionMethod;
use RuntimeException;

/**
 * Roteador simples com middlewares nomeados.
 */
final class Router
{
    /** @var array<int, array{method:string,path:string,handler:mixed,middleware:array<int,string>,regex:string,params:array<int,string>}> */
    private array $routes = [];

    /** @param array<int, string> $middleware */
    public function get(string $path, mixed $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    /** @param array<int, string> $middleware */
    public function post(string $path, mixed $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    /** @param array<int, string> $middleware */
    public function put(string $path, mixed $handler, array $middleware = []): void
    {
        $this->add('PUT', $path, $handler, $middleware);
    }

    /** @param array<int, string> $middleware */
    public function delete(string $path, mixed $handler, array $middleware = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware);
    }

    /** @param array<int, string> $middleware */
    private function add(string $method, string $path, mixed $handler, array $middleware): void
    {
        $params = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $m) use (&$params): string {
            $name = $m[1];
            $params[] = $name;

            // {id} continua numérico. O token opaco do convite é hex de 64 caracteres.
            if ($name === 'token') {
                return '([0-9a-fA-F]{64})';
            }

            return '([0-9]+)';
        }, $path);

        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler,
            'middleware' => $middleware,
            'regex' => '#^' . ($regex ?? $path) . '$#',
            'params' => $params,
        ];
    }

    public function dispatch(string $method, string $path): void
    {
        $method = strtoupper($method);
        $allowed = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }

            if ($route['method'] !== $method) {
                $allowed = true;
                continue;
            }

            $params = [];
            foreach ($route['params'] as $index => $name) {
                $params[$name] = $matches[$index + 1] ?? null;
            }

            $request = Request::capture();
            $handler = fn () => $this->invoke($route['handler'], $request, $params);

            $this->runMiddleware($route['middleware'], $request, $handler);
            return;
        }

        if ($allowed) {
            Response::html('<h1>405 — Método não permitido</h1>', 405);
        }

        Response::html('<h1>404 — Página não encontrada</h1>', 404);
    }

    /** @param array<int, string> $middleware */
    private function runMiddleware(array $middleware, Request $request, callable $final): void
    {
        $next = $final;

        foreach (array_reverse($middleware) as $name) {
            $current = $next;
            $next = static function () use ($name, $request, $current): void {
                $name = trim($name);

                if ($name === 'session') {
                    \App\Middleware\SessionMiddleware::handle($request, $current);
                    return;
                }

                if ($name === 'csrf') {
                    \App\Middleware\CsrfMiddleware::handle($request, $current);
                    return;
                }

                if (str_starts_with($name, 'rate:')) {
                    \App\Middleware\RateLimitMiddleware::handle($request, substr($name, 5), $current);
                    return;
                }

                if ($name === 'auth') {
                    \App\Middleware\AuthMiddleware::handle($request, $current);
                    return;
                }

                if ($name === 'trial') {
                    \App\Middleware\TrialMiddleware::handle($request, $current);
                    return;
                }

                if (str_starts_with($name, 'perm:')) {
                    // PermissionMiddleware é fornecido pela base (Etapa 0).
                    $current();
                    return;
                }

                throw new RuntimeException('Middleware desconhecido: ' . $name);
            };
        }

        $next();
    }

    /** @param array<string, string|null> $params */
    private function invoke(mixed $handler, Request $request, array $params): void
    {
        if ($handler instanceof Closure) {
            $handler($request, $params);
            return;
        }

        if (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;

            if (is_string($class)) {
                $class = new $class();
            }

            if (!is_object($class) || !is_string($method) || !method_exists($class, $method)) {
                throw new RuntimeException('Handler inválido.');
            }

            $reflection = new ReflectionMethod($class, $method);
            $args = [];
            foreach ($reflection->getParameters() as $parameter) {
                $type = $parameter->getType();
                $typeName = $type instanceof \ReflectionNamedType ? $type->getName() : '';
                if ($typeName === Request::class) {
                    $args[] = $request;
                } elseif (isset($params[$parameter->getName()])) {
                    $args[] = $params[$parameter->getName()];
                } elseif ($parameter->isDefaultValueAvailable()) {
                    $args[] = $parameter->getDefaultValue();
                } else {
                    $args[] = null;
                }
            }

            $class->{$method}(...$args);
            return;
        }

        throw new RuntimeException('Handler inválido.');
    }
}
