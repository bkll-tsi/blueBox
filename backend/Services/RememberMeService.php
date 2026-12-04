<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Usuario;
use App\Repositories\UsuarioRepository;
use App\Support\Logger;
use PDO;
use Throwable;

/**
 * Mantém o usuário autenticado entre visitas usando um token opaco.
 *
 * O cookie guarda apenas seletor + validador. O validador nunca é salvo no
 * banco: armazenamos somente o hash SHA-256. A senha jamais vai para o cookie.
 */
final class RememberMeService
{
    public const COOKIE_NAME = 'BLUEBOX_REMEMBER';
    public const LIFETIME_DAYS = 30;

    private PDO $pdo;
    private UsuarioRepository $usuarios;

    public function __construct(?PDO $pdo = null, ?UsuarioRepository $usuarios = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
        $this->usuarios = $usuarios ?? new UsuarioRepository($this->pdo);
    }

    /**
     * Cria um novo token persistente para o usuário e grava o cookie.
     */
    public function issue(Usuario $usuario, ?string $ip = null, ?string $userAgent = null): void
    {
        if (headers_sent()) {
            return;
        }

        // Evita manter tokens antigos do mesmo navegador quando um novo é emitido.
        $this->revokeCurrent();

        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $expires = time() + (self::LIFETIME_DAYS * 86400);

        $stmt = $this->pdo->prepare(
            'INSERT INTO remember_tokens
                (usuario_id, selector, token_hash, session_version, expira_em, ip, user_agent)
             VALUES
                (:usuario_id, :selector, :token_hash, :session_version, :expira_em, :ip, :user_agent)'
        );
        $stmt->execute([
            'usuario_id' => $usuario->id,
            'selector' => $selector,
            'token_hash' => hash('sha256', $validator),
            'session_version' => $usuario->sessionVersion,
            'expira_em' => date('Y-m-d H:i:s', $expires),
            'ip' => $this->normalizeIp($ip),
            'user_agent' => $this->normalizeUserAgent($userAgent),
        ]);

        $this->deleteExpired();

        setcookie(
            self::COOKIE_NAME,
            $selector . ':' . $validator,
            $this->cookieOptions($expires)
        );
    }

    /**
     * Recupera o usuário a partir do cookie, validando token e versão da sessão.
     */
    public function userFromCookie(): ?Usuario
    {
        $cookie = $this->readCookie();

        if ($cookie === null) {
            return null;
        }

        [$selector, $validator] = $cookie;

        $stmt = $this->pdo->prepare(
            'SELECT usuario_id, token_hash, session_version, expira_em
             FROM remember_tokens
             WHERE selector = :selector
             LIMIT 1'
        );
        $stmt->execute(['selector' => $selector]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            $this->clearCookie();
            return null;
        }

        $expiresAt = strtotime((string) ($row['expira_em'] ?? ''));

        if ($expiresAt === false || $expiresAt <= time()) {
            $this->deleteSelector($selector);
            $this->clearCookie();
            return null;
        }

        if (!hash_equals((string) ($row['token_hash'] ?? ''), hash('sha256', $validator))) {
            $this->deleteSelector($selector);
            $this->clearCookie();
            Logger::security('Token de lembrar-me com validador inválido.', [
                'usuario_id' => (int) ($row['usuario_id'] ?? 0),
            ]);
            return null;
        }

        $usuario = $this->usuarios->findById((int) ($row['usuario_id'] ?? 0));

        if (
            $usuario === null
            || !$usuario->podeAutenticar()
            || !$usuario->sessaoValida((int) ($row['session_version'] ?? 0))
        ) {
            $this->deleteSelector($selector);
            $this->clearCookie();
            return null;
        }

        $this->touchSelector($selector);

        return $usuario;
    }

    /**
     * Remove o token do dispositivo atual e expira o cookie.
     */
    public function revokeCurrent(): void
    {
        $cookie = $this->readCookie();

        if ($cookie !== null) {
            try {
                $this->deleteSelector($cookie[0]);
            } catch (Throwable $e) {
                Logger::app('Falha ao revogar token de lembrar-me.', ['erro' => $e->getMessage()]);
            }
        }

        $this->clearCookie();
    }

    public function clearCookie(): void
    {
        if (headers_sent()) {
            return;
        }

        setcookie(self::COOKIE_NAME, '', $this->cookieOptions(time() - 42000));
    }

    /** @return array{0:string,1:string}|null */
    private function readCookie(): ?array
    {
        $raw = $_COOKIE[self::COOKIE_NAME] ?? null;

        if (!is_string($raw) || preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $raw, $matches) !== 1) {
            return null;
        }

        return [$matches[1], $matches[2]];
    }

    private function deleteSelector(string $selector): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM remember_tokens WHERE selector = :selector');
        $stmt->execute(['selector' => $selector]);
    }

    private function touchSelector(string $selector): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE remember_tokens
             SET ultimo_uso_em = NOW()
             WHERE selector = :selector'
        );
        $stmt->execute(['selector' => $selector]);
    }

    private function deleteExpired(): void
    {
        $this->pdo->exec('DELETE FROM remember_tokens WHERE expira_em < NOW()');
    }

    /** @return array{expires:int,path:string,secure:bool,httponly:bool,samesite:string} */
    private function cookieOptions(int $expires): array
    {
        return [
            'expires' => $expires,
            'path' => $this->basePath(),
            'secure' => $this->isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }

    private function basePath(): string
    {
        $basePath = parse_url((string) config('app.url', ''), PHP_URL_PATH) ?: '/';
        $basePath = '/' . trim((string) $basePath, '/');

        return $basePath === '/' ? '/' : $basePath;
    }

    private function isSecure(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    }

    private function normalizeIp(?string $ip): ?string
    {
        $value = trim((string) $ip);

        return filter_var($value, FILTER_VALIDATE_IP) ? $value : null;
    }

    private function normalizeUserAgent(?string $userAgent): ?string
    {
        $value = trim((string) $userAgent);

        return $value === '' ? null : mb_substr($value, 0, 255);
    }
}
