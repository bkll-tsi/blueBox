<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\DTO\LoginResult;
use App\Middleware\SessionMiddleware;
use App\Models\Usuario;
use App\Repositories\UsuarioRepository;
use App\Support\Logger;
use App\Support\RateLimit;
use App\Validation\EmailValidator;
use PDO;
use Throwable;

/**
 * Regras de login, sessão e logout.
 */
final class AuthService
{
    /**
     * Hash válido de uma senha aleatória. É usado para equalizar o tempo de
     * resposta quando o e-mail informado não existe.
     */
    public const DUMMY_HASH = '$2y$10$s7/LeORX.hZek37yzNKl9eQ6Kj0CwUeNU30/Vm1HqFSuwfOHVNrnO';

    public const EMAIL_LIMIT = 5;
    public const IP_LIMIT = 20;
    public const LIMIT_WINDOW = 900;

    private UsuarioRepository $usuarios;

    public function __construct(?PDO $pdo = null, ?UsuarioRepository $usuarios = null)
    {
        $this->usuarios = $usuarios ?? new UsuarioRepository($pdo ?? Database::pdo());
    }

    /**
     * Tenta autenticar o usuário.
     */
    public function attempt(string $email, string $senha, ?string $redirectTo = null, string $ip = '0.0.0.0'): LoginResult
    {
        $email = EmailValidator::normalize($email);
        $ip = $this->normalizeIp($ip);

        $rate = RateLimit::hit($this->emailKey($email, $ip), self::EMAIL_LIMIT, self::LIMIT_WINDOW);

        if (!$rate['allowed']) {
            Logger::security('Rate limit de login por e-mail/IP atingido.', [
                'email_hash' => hash('sha256', $email),
                'ip' => $ip,
            ]);

            return LoginResult::falha(
                'rate_limited',
                'Muitas tentativas. Tente novamente em 15 minutos.',
                $rate['retry_after']
            );
        }

        $usuario = $this->usuarios->findByEmail($email);

        if ($usuario === null) {
            // Executa a verificação mesmo sem usuário para não vazar tempo.
            password_verify($senha, self::DUMMY_HASH);

            Logger::security('Tentativa de login com e-mail inexistente.', [
                'email_hash' => hash('sha256', $email),
                'ip' => $ip,
            ]);

            return LoginResult::falha('invalid', 'E-mail ou senha incorretos.');
        }

        if ($usuario->senhaHash() === '' || !password_verify($senha, $usuario->senhaHash())) {
            Logger::security('Tentativa de login com senha inválida.', [
                'usuario_id' => $usuario->id,
                'ip' => $ip,
            ]);

            return LoginResult::falha('invalid', 'E-mail ou senha incorretos.');
        }

        if ($usuario->emailPendente()) {
            Logger::security('Tentativa de login com e-mail pendente.', [
                'usuario_id' => $usuario->id,
                'ip' => $ip,
            ]);

            return LoginResult::falha('email_pending', 'Confirme seu e-mail para acessar.');
        }

        // A senha já foi conferida: é seguro dizer que o acesso está inativo.
        if (!$usuario->estaAtivo()) {
            Logger::security('Tentativa de login com usuário inativo.', [
                'usuario_id' => $usuario->id,
                'ip' => $ip,
            ]);

            return LoginResult::falha(
                'inactive',
                'Seu acesso está inativo. Fale com o administrador da sua equipe para reativá-lo.'
            );
        }

        if (!$usuario->podeAutenticar()) {
            Logger::security('Tentativa de login com acesso indisponível.', [
                'usuario_id' => $usuario->id,
                'ip' => $ip,
            ]);

            return LoginResult::falha('invalid', 'E-mail ou senha incorretos.');
        }

        $this->rehashIfNeeded($usuario, $senha);

        try {
            $this->usuarios->touchLastAccess($usuario->id);
        } catch (Throwable $e) {
            Logger::app('Falha ao atualizar último acesso.', ['erro' => $e->getMessage()]);
        }

        $destino = $usuario->conta->restrita()
            ? '/trial-expirado'
            : (self::redirectToSeguro($redirectTo) ?? '/painel');

        Logger::security('Login realizado.', [
            'usuario_id' => $usuario->id,
            'conta_id' => $usuario->contaId,
            'ip' => $ip,
        ]);

        return LoginResult::sucesso($usuario, $destino);
    }

    /**
     * Regenera o ID e grava os dados mínimos da sessão autenticada.
     */
    public function loginSession(Usuario $usuario): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            SessionMiddleware::start();
        }

        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        $now = time();
        $_SESSION['uid'] = $usuario->id;
        $_SESSION['conta_id'] = $usuario->contaId;
        $_SESSION['session_version'] = $usuario->sessionVersion;
        $_SESSION['last_activity'] = $now;
        $_SESSION['created_at'] = $now;

        // Compatibilidade com o controle de timeouts do SessionMiddleware.
        $_SESSION['__last_activity'] = $now;
        $_SESSION['__created_at'] = $now;
        $_SESSION['__last_regeneration'] = $now;

        // Rotaciona também o token CSRF após a troca de contexto.
        unset($_SESSION['_csrf']);
    }

    /**
     * Encerra a sessão e expira o cookie.
     */
    public function logout(): void
    {
        try {
            (new RememberMeService())->revokeCurrent();
        } catch (Throwable $e) {
            Logger::app('Falha ao revogar lembrar-me no logout.', ['erro' => $e->getMessage()]);
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            SessionMiddleware::start();
        }

        $_SESSION = [];

        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        session_destroy();

        $this->expireCookie();
    }

    /**
     * Aceita apenas caminho interno. Rejeita URL absoluta e esquema/host.
     */
    public static function redirectToSeguro(?string $redirectTo): ?string
    {
        $value = trim((string) $redirectTo);

        if ($value === '' || strlen($value) > 2048) {
            return null;
        }

        // Precisa ser caminho interno absoluto e nunca começar com // ou /\.
        if (!str_starts_with($value, '/') || preg_match('#^/[/\\\\]#', $value) === 1) {
            return null;
        }

        if (str_contains($value, "\0") || preg_match('/[\r\n]/', $value) === 1) {
            return null;
        }

        $parts = parse_url($value);
        if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
            return null;
        }

        return $value;
    }

    public function isContaBloqueada(Usuario $usuario): bool
    {
        return $usuario->conta->restrita();
    }

    public function emailKey(string $email, string $ip): string
    {
        return 'login:e:' . hash('sha256', EmailValidator::normalize($email)) . ':ip:' . $this->normalizeIp($ip);
    }

    private function rehashIfNeeded(Usuario $usuario, string $senha): void
    {
        $hash = $usuario->senhaHash();
        $algorithm = $this->passwordAlgorithm();

        if ($hash === '' || !password_needs_rehash($hash, $algorithm)) {
            return;
        }

        $novoHash = password_hash($senha, $algorithm);
        if (!is_string($novoHash) || $novoHash === '') {
            return;
        }

        try {
            $this->usuarios->updatePasswordHash($usuario->id, $novoHash);
        } catch (Throwable $e) {
            Logger::app('Falha ao atualizar hash de senha.', ['erro' => $e->getMessage()]);
        }
    }

    /** @return string|int */
    private function passwordAlgorithm(): string|int
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }

    private function normalizeIp(string $ip): string
    {
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    private function expireCookie(): void
    {
        if (headers_sent()) {
            return;
        }

        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => (string) ($params['path'] ?? '/'),
            'domain' => (string) ($params['domain'] ?? ''),
            'secure' => (bool) ($params['secure'] ?? false),
            'httponly' => (bool) ($params['httponly'] ?? true),
            'samesite' => (string) ($params['samesite'] ?? 'Lax'),
        ]);
    }
}
