<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Support\Auth;

/**
 * Bloqueia rotas administrativas quando a conta está bloqueada ou o trial venceu.
 */
final class TrialMiddleware
{
    /** @var array<int, string> */
    private const WHITELIST = [
        '/trial-expirado',
        '/logout',
        '/configuracoes/conta',
    ];

    public static function handle(Request $request, callable $next): void
    {
        $usuario = Auth::user();

        if ($usuario === null) {
            Response::redirect('/login?redirect_to=' . rawurlencode($request->path()));
        }

        if (in_array($request->path(), self::WHITELIST, true)) {
            $next();
            return;
        }

        if (!$usuario->conta->restrita()) {
            $next();
            return;
        }

        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => 'TRIAL_EXPIRED',
                    'message' => 'Seu período de teste terminou. Regularize o plano para continuar.',
                ],
            ], 403);
        }

        Response::redirect('/trial-expirado');
    }
}
