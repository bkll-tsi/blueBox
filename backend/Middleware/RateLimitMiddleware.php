<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Support\Logger;
use App\Support\RateLimit;

/**
 * Rate limit por chave + IP.
 */
final class RateLimitMiddleware
{
    public static function handle(Request $request, string $policyKey, callable $next): void
    {
        [$limit, $window] = RateLimit::policy($policyKey);
        $key = $policyKey . ':' . $request->ip();

        $result = RateLimit::hit($key, $limit, $window);

        if (!$result['allowed']) {
            Logger::security('Rate limit atingido.', [
                'chave' => $key,
                'limite' => $limit,
                'janela' => $window,
            ]);

            header('Retry-After: ' . $result['retry_after']);

            $message = $policyKey === 'upload'
                ? 'Muitos envios. Tente novamente mais tarde.'
                : 'Muitas tentativas. Tente novamente mais tarde.';

            if ($request->wantsJson()) {
                Response::json([
                    'ok' => false,
                    'error' => [
                        'code' => 'RATE_LIMITED',
                        'message' => $message,
                        'retry_after' => $result['retry_after'],
                    ],
                ], 429);
            }

            Response::html(
                '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>429 — Muitas tentativas</title>'
                . '<body style="font-family:system-ui;background:#F7F8FC;color:#07113E;display:grid;place-items:center;min-height:100vh;margin:0">'
                . '<main style="background:#fff;border:1px solid #E6E8F2;border-radius:16px;padding:32px;max-width:480px;text-align:center">'
                . '<h1 style="margin-top:0">Muitas tentativas</h1><p>' . e($message) . '</p>'
                . '<p><a href="' . e(url('/cadastro/responsavel')) . '">Voltar ao cadastro</a></p></main></body></html>',
                429
            );
        }

        $next();
    }
}
