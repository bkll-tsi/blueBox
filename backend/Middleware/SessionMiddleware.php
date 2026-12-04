<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Services\AuthService;
use App\Services\RememberMeService;
use App\Support\Logger;
use Throwable;

/**
 * Sessão segura, com idle timeout de 30 min e absoluto de 8 h.
 */
final class SessionMiddleware
{
    public const IDLE_SECONDS = 1800;
    public const ABSOLUTE_SECONDS = 28800;

    public static function handle(Request $request, callable $next): void
    {
        self::start();
        self::attemptRememberedLogin();
        $next();
    }

    /**
     * Tenta restaurar a sessão a partir do cookie "Lembrar de mim".
     */
    public static function attemptRememberedLogin(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        if ((int) ($_SESSION['uid'] ?? 0) > 0) {
            return true;
        }

        try {
            $usuario = (new RememberMeService())->userFromCookie();

            if ($usuario === null) {
                return false;
            }

            (new AuthService())->loginSession($usuario);

            Logger::security('Login automático via lembrar de mim.', [
                'usuario_id' => $usuario->id,
                'conta_id' => $usuario->contaId,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            ]);

            return true;
        } catch (Throwable $e) {
            Logger::app('Falha ao restaurar login automático.', [
                'erro' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            self::refreshTimeouts();
            return;
        }

        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        $basePath = parse_url((string) config('app.url', ''), PHP_URL_PATH) ?: '/';
        $basePath = '/' . trim($basePath, '/');
        if ($basePath === '/') {
            $basePath = '/';
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.gc_maxlifetime', (string) self::ABSOLUTE_SECONDS);

        session_name('BLUEBOX_SESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => $basePath,
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if (!headers_sent()) {
            session_start();
        }

        self::refreshTimeouts();
    }

    private static function refreshTimeouts(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $now = time();
        $created = (int) ($_SESSION['__created_at'] ?? 0);
        $last = (int) ($_SESSION['__last_activity'] ?? 0);

        if ($created === 0) {
            $_SESSION['__created_at'] = $now;
        }

        $expired = ($last > 0 && ($now - $last) > self::IDLE_SECONDS)
            || ($created > 0 && ($now - $created) > self::ABSOLUTE_SECONDS);

        if ($expired) {
            $_SESSION = [];
            if (!headers_sent()) {
                session_regenerate_id(true);
            }
            $_SESSION['__created_at'] = $now;
        }

        $_SESSION['__last_activity'] = $now;
    }
}
