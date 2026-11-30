<?php

declare(strict_types=1);

use App\Core\Response;
use App\Support\Logger;

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

$localFile = __DIR__ . '/Config/config.local.php';
$local = is_file($localFile) ? require $localFile : [];

$GLOBALS['__bluebox_config'] = [
    'app' => array_replace_recursive(require __DIR__ . '/Config/app.php', (array) ($local['app'] ?? [])),
    'db' => array_replace_recursive(require __DIR__ . '/Config/database.php', (array) ($local['db'] ?? [])),
    'mail' => array_replace_recursive(require __DIR__ . '/Config/mail.php', (array) ($local['mail'] ?? [])),
];

require_once __DIR__ . '/Support/helpers.php';

date_default_timezone_set((string) config('app.timezone', 'America/Sao_Paulo'));
mb_internal_encoding('UTF-8');

$debug = (bool) config('app.debug', false);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
}

set_exception_handler(static function (Throwable $e): void {
    $correlationId = bin2hex(random_bytes(8));

    Logger::app('Exceção não tratada.', [
        'correlation_id' => $correlationId,
        'erro' => $e->getMessage(),
        'arquivo' => $e->getFile(),
        'linha' => $e->getLine(),
    ]);

    $detail = '';
    if ((bool) config('app.debug', false)) {
        $detail = '<pre style="white-space:pre-wrap;font-size:12px;background:#F7F8FC;padding:16px;border-radius:8px">'
            . e($e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine()) . '</pre>';
    }

    Response::html(
        '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>500 — Erro inesperado</title>'
        . '<body style="font-family:system-ui;background:#F7F8FC;color:#07113E;display:grid;place-items:center;min-height:100vh;margin:0">'
        . '<main style="background:#fff;border:1px solid #E6E8F2;border-radius:16px;padding:32px;max-width:560px">'
        . '<h1 style="margin-top:0">Algo deu errado</h1>'
        . '<p>Tente novamente em alguns instantes. Se persistir, informe o código <strong>' . e($correlationId) . '</strong>.</p>'
        . $detail
        . '<p><a href="' . e(url('/cadastro/responsavel')) . '">Voltar ao cadastro</a></p></main></body></html>',
        500
    );
});
