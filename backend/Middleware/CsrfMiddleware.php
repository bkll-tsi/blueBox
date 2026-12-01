<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Support\Logger;

/**
 * Validação de CSRF para métodos que alteram estado.
 */
final class CsrfMiddleware
{
    public static function handle(Request $request, callable $next): void
    {
        $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $sessionToken = $_SESSION['_csrf'] ?? '';

        $valid = is_string($token)
            && is_string($sessionToken)
            && $sessionToken !== ''
            && $token !== ''
            && hash_equals($sessionToken, $token);

        if (!$valid) {
            Logger::security('Token CSRF inválido.', [
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            if ($request->wantsJson()) {
                Response::json([
                    'ok' => false,
                    'error' => [
                        'code' => 'CSRF_INVALID',
                        'message' => 'Sua sessão expirou. Atualize a página e tente novamente.',
                    ],
                ], 403);
            }

            // 403 (e não 419, fora do padrão) para o Apache não converter a resposta em 500.
            Response::html(
                '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>403 — Sessão expirada</title>'
                . '<body style="font-family:system-ui;background:#F7F8FC;color:#07113E;display:grid;place-items:center;min-height:100vh;margin:0">'
                . '<main style="background:#fff;border:1px solid #E6E8F2;border-radius:16px;padding:32px;max-width:480px;text-align:center">'
                . '<h1 style="margin-top:0">Sessão expirada</h1><p>Atualize a página e tente novamente.</p>'
                . '<p><a href="' . e(url('/cadastro/responsavel')) . '">Voltar ao cadastro</a></p></main></body></html>',
                403
            );
        }

        $next();
    }
}
