<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Respostas HTTP da aplicação.
 */
final class Response
{
    public static function html(string $body, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        echo $body;
        exit;
    }

    /** @param array<string, mixed> $data */
    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        exit;
    }

    public static function redirect(string $path, int $status = 302): never
    {
        $location = str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            ? $path
            : url($path);

        header('Location: ' . $location, true, $status);
        exit;
    }

    public static function download(string $path, string $name, string $mime): never
    {
        if (!is_file($path)) {
            self::html('<h1>Arquivo não encontrado.</h1>', 404);
        }

        $nome = basename(str_replace('\\', '/', $name));
        $ascii = preg_replace('/[^\x20-\x7E]/', '_', $nome) ?? 'arquivo';
        $ascii = str_replace(['"', '\\', "\r", "\n"], '_', $ascii);
        $mime = preg_match('#^[a-z0-9.+-]+/[a-z0-9.+-]+$#i', $mime) === 1
            ? $mime
            : 'application/octet-stream';

        header('Content-Type: ' . $mime);
        header(
            'Content-Disposition: attachment; filename="' . $ascii . '"; '
            . "filename*=UTF-8''" . rawurlencode($nome)
        );
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        header('Content-Length: ' . (string) filesize($path));
        readfile($path);
        exit;
    }
}
