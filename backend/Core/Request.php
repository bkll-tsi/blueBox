<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Requisição HTTP normalizada.
 */
final class Request
{
    /** @var array<string, mixed> */
    private array $input;
    /** @var array<string, mixed> */
    private array $query;
    /** @var array<string, mixed> */
    private array $files;

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $query
     * @param array<string, mixed> $files
     */
    public function __construct(array $input = [], array $query = [], array $files = [])
    {
        $this->input = $input;
        $this->query = $query;
        $this->files = $files;
    }

    public static function capture(): self
    {
        return new self($_POST, $_GET, $_FILES);
    }

    /**
     * Caminho da requisição já sem o diretório base da aplicação.
     */
    public static function pathFromGlobals(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = rawurldecode($path);

        $basePath = parse_url((string) config('app.url', ''), PHP_URL_PATH) ?: '';
        $basePath = rtrim($basePath, '/');

        if ($basePath !== '' && $basePath !== '/' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        }

        $path = '/' . ltrim($path, '/');
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        return $path === '' ? '/' : $path;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->input[$key] ?? $this->query[$key] ?? $default;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function file(string $key): mixed
    {
        return $this->files[$key] ?? null;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return array_merge($this->query, $this->input);
    }

    public function wantsJson(): bool
    {
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        $xhr = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));

        return str_contains($accept, 'application/json') || $xhr === 'xmlhttprequest';
    }

    public function ip(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    public function method(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    public function path(): string
    {
        return self::pathFromGlobals();
    }
}
