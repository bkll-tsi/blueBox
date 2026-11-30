<?php

declare(strict_types=1);

use App\Core\Response;
use App\Middleware\SessionMiddleware;

/**
 * Configuração carregada no bootstrap.
 *
 * @return mixed
 */
function config(?string $key = null, mixed $default = null): mixed
{
    $config = $GLOBALS['__bluebox_config'] ?? [];

    if ($key === null || $key === '') {
        return $config;
    }

    $value = $config;
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }

    return $value;
}

/**
 * Escapa saída HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Caminho interno absoluto, sem host.
 *
 * Mantém o host/porta que o usuário está acessando, evitando perder o cookie
 * de sessão quando o sistema é aberto por 127.0.0.1 em vez de localhost.
 * Para URL completa (e-mails, webhooks), use absolute_url().
 */
function url(string $path = '/'): string
{
    if (preg_match('#^https?://#i', $path) === 1 || str_starts_with($path, '#')) {
        return $path;
    }

    $basePath = (string) (parse_url((string) config('app.url', ''), PHP_URL_PATH) ?? '');
    $basePath = '/' . trim($basePath, '/');
    if ($basePath === '/') {
        $basePath = '';
    }

    return $basePath . '/' . ltrim($path, '/');
}

/**
 * URL completa a partir de app.url (para links em e-mail, por exemplo).
 */
function absolute_url(string $path = '/'): string
{
    if (preg_match('#^https?://#i', $path) === 1 || str_starts_with($path, '#')) {
        return $path;
    }

    return rtrim((string) config('app.url', ''), '/') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('frontend/assets/' . ltrim($path, '/'));
}

function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        SessionMiddleware::start();
    }

    if (!isset($_SESSION['_csrf']) || !is_string($_SESSION['_csrf']) || strlen($_SESSION['_csrf']) < 32) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function old(string $key, mixed $default = ''): mixed
{
    $old = $GLOBALS['__bluebox_old'] ?? $_SESSION['_old'] ?? [];

    return is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
}

/** @param array<string, string> $errors */
function error_for(array $errors, string $field): string
{
    return (string) ($errors[$field] ?? '');
}

/** @param array<string, string> $errors */
function has_error(array $errors, string $field): bool
{
    return isset($errors[$field]) && $errors[$field] !== '';
}

/** @param array<string, string> $errors */
function first_error_field(array $errors): ?string
{
    foreach ($errors as $field => $message) {
        if ($message !== '') {
            return (string) $field;
        }
    }

    return null;
}

function money(mixed $value): string
{
    if ($value === null || $value === '') {
        return '—';
    }

    return 'R$ ' . number_format((float) $value, 2, ',', '.');
}

function date_br(?string $date): string
{
    if ($date === null || $date === '') {
        return '—';
    }

    $timestamp = strtotime($date);
    return $timestamp === false ? '—' : date('d/m/Y', $timestamp);
}

function datetime_br(?string $date): string
{
    if ($date === null || $date === '') {
        return '—';
    }

    $timestamp = strtotime($date);
    return $timestamp === false ? '—' : date('d/m/Y H:i', $timestamp);
}

function abort(int $status, string $message = ''): never
{
    $messages = [
        403 => 'Acesso negado.',
        404 => 'Página não encontrada.',
        419 => 'Sua sessão expirou. Atualize a página e tente novamente.',
        429 => 'Muitas tentativas. Tente novamente em alguns minutos.',
    ];

    $message = $message !== '' ? $message : ($messages[$status] ?? 'Erro inesperado.');
    Response::html('<h1>' . $status . '</h1><p>' . e($message) . '</p>', $status);
}
