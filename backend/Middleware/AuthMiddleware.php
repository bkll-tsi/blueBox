<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Repositories\UsuarioRepository;
use App\Support\Auth;
use App\Support\Logger;

/**
 * Recarrega usuário e conta do banco e valida a versão da sessão.
 */
final class AuthMiddleware
{
    public const REGENERATE_SECONDS = 900;

    public static function handle(Request $request, callable $next): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            SessionMiddleware::start();
        }

        $uid = (int) ($_SESSION['uid'] ?? 0);
        $sessionVersion = (int) ($_SESSION['session_version'] ?? 0);

        if ($uid <= 0) {
            SessionMiddleware::attemptRememberedLogin();
            $uid = (int) ($_SESSION['uid'] ?? 0);
            $sessionVersion = (int) ($_SESSION['session_version'] ?? 0);
        }

        if ($uid <= 0) {
            self::deny($request, 'Sessão ausente.');
        }

        try {
            $usuario = (new UsuarioRepository())->findById($uid);
        } catch (\Throwable $e) {
            Logger::app('Falha ao recarregar usuário autenticado.', ['erro' => $e->getMessage()]);
            self::deny($request, 'Falha ao validar a sessão.');
        }

        if ($usuario === null || !$usuario->podeAutenticar() || !$usuario->sessaoValida($sessionVersion)) {
            self::deny($request, 'Sessão inválida ou expirada.');
        }

        Auth::set($usuario);

        // Mantém a conta da sessão alinhada ao banco sem expor permissões.
        $_SESSION['conta_id'] = $usuario->contaId;
        $_SESSION['session_version'] = $usuario->sessionVersion;

        self::maybeRegenerate();

        $next();
    }

    private static function maybeRegenerate(): void
    {
        $last = (int) ($_SESSION['__last_regeneration'] ?? 0);
        $now = time();

        if ($last <= 0) {
            $_SESSION['__last_regeneration'] = $now;
            return;
        }

        if (($now - $last) < self::REGENERATE_SECONDS || headers_sent()) {
            return;
        }

        session_regenerate_id(true);
        $_SESSION['__last_regeneration'] = $now;
    }

    private static function deny(Request $request, string $reason): never
    {
        unset(
            $_SESSION['uid'],
            $_SESSION['conta_id'],
            $_SESSION['session_version'],
            $_SESSION['last_activity'],
            $_SESSION['created_at']
        );

        Auth::set(null);

        Logger::security('Acesso sem sessão válida.', [
            'motivo' => $reason,
            'path' => $request->path(),
            'ip' => $request->ip(),
        ]);

        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => 'UNAUTHENTICATED',
                    'message' => 'Sua sessão expirou. Faça login novamente.',
                ],
            ], 401);
        }

        $target = $request->path();
        $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
        if ($query !== '') {
            $target .= '?' . $query;
        }

        Response::redirect('/login?redirect_to=' . rawurlencode($target));
    }
}
