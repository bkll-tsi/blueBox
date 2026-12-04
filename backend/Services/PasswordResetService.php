<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Mail\MailService;
use App\Middleware\SessionMiddleware;
use App\Models\Usuario;
use App\Repositories\RecuperacaoSenhaRepository;
use App\Repositories\UsuarioRepository;
use App\Support\Logger;
use App\Support\RateLimit;
use App\Validation\EmailValidator;
use App\Validation\PasswordValidator;
use DateTimeImmutable;
use PDO;
use Throwable;

/**
 * Recuperação e redefinição de senha por código de 6 dígitos.
 *
 * Regras: 10 minutos, 5 tentativas, uso único e invalidação das sessões
 * antigas via session_version. As respostas de solicitação são neutras para
 * não revelar se o e-mail existe.
 */
final class PasswordResetService
{
    public const CODE_MINUTES = 10;
    public const CODE_ATTEMPTS = 5;
    public const SESSION_MINUTES = 15;
    public const REQUEST_LIMIT = 5;
    public const REQUEST_WINDOW = 3600;

    private PDO $pdo;
    private MailService $mail;
    private UsuarioRepository $usuarios;
    private RecuperacaoSenhaRepository $codigos;

    public function __construct(
        ?PDO $pdo = null,
        ?MailService $mail = null,
        ?UsuarioRepository $usuarios = null,
        ?RecuperacaoSenhaRepository $codigos = null
    ) {
        $this->pdo = $pdo ?? Database::pdo();
        $this->mail = $mail ?? new MailService();
        $this->usuarios = $usuarios ?? new UsuarioRepository($this->pdo);
        $this->codigos = $codigos ?? new RecuperacaoSenhaRepository($this->pdo);
    }

    /**
     * Solicita um código. A resposta é sempre neutra para o usuário final.
     *
     * @return array{ok:bool,sent:bool,eligible:bool,retry_after?:int}
     */
    public function solicitar(string $email, string $ip): array
    {
        $email = EmailValidator::normalize($email);
        $ip = $this->normalizeIp($ip);

        $limit = RateLimit::hit(
            $this->requestKey($email, $ip),
            self::REQUEST_LIMIT,
            self::REQUEST_WINDOW
        );

        if (!$limit['allowed']) {
            Logger::security('Rate limit de recuperação de senha atingido.', [
                'email_hash' => hash('sha256', $email),
                'ip' => $ip,
            ]);

            return [
                'ok' => false,
                'sent' => false,
                'eligible' => false,
                'retry_after' => $limit['retry_after'],
            ];
        }

        $usuario = $this->usuarios->findByEmail($email);

        if ($usuario === null || !$usuario->podeAutenticar()) {
            // Mantém um custo aproximado de CPU/idempotência sem criar código.
            hash('sha256', bin2hex(random_bytes(16)));

            Logger::security('Solicitação de recuperação para e-mail não elegível.', [
                'email_hash' => hash('sha256', $email),
                'ip' => $ip,
            ]);

            return ['ok' => true, 'sent' => false, 'eligible' => false];
        }

        $codigo = $this->generateCode();
        $expiraEm = (new DateTimeImmutable())->modify('+' . self::CODE_MINUTES . ' minutes');

        try {
            $this->transaction(function () use ($usuario, $codigo, $expiraEm, $ip): void {
                $this->codigos->invalidarPendentes($usuario->id);
                $this->codigos->create($usuario->id, hash('sha256', $codigo), $expiraEm, $ip);
            });
        } catch (Throwable $e) {
            Logger::app('Falha ao criar código de recuperação de senha.', [
                'usuario_id' => $usuario->id,
                'erro' => $e->getMessage(),
            ]);

            // Falha interna não pode revelar nada ao solicitante.
            return ['ok' => true, 'sent' => false, 'eligible' => true];
        }

        $enviado = $this->mail->send(
            $usuario->email,
            'Redefinição de senha — Blue Box',
            'recuperacao-senha',
            [
                'nome' => $usuario->nome,
                'codigo' => $codigo,
                'expira_minutos' => self::CODE_MINUTES,
            ]
        );

        if (!$enviado) {
            Logger::app('Falha ao enviar o e-mail de recuperação de senha.', [
                'usuario_id' => $usuario->id,
            ]);
        } else {
            Logger::security('Código de recuperação de senha enviado.', [
                'usuario_id' => $usuario->id,
                'ip' => $ip,
            ]);
        }

        return ['ok' => true, 'sent' => $enviado, 'eligible' => true];
    }

    /**
     * Valida o código pendente mais recente e cria a sessão de reset.
     *
     * @return array{ok:bool,error?:string}
     */
    public function validar(string $usuarioId, string $codigo, string $ip): array
    {
        $usuarioId = (int) $usuarioId;
        $codigo = $this->normalizeCode($codigo);
        $ip = $this->normalizeIp($ip);

        if ($usuarioId <= 0 || strlen($codigo) !== 6) {
            return ['ok' => false, 'error' => 'codigo'];
        }

        $usuario = $this->usuarios->findById($usuarioId);

        if ($usuario === null || !$usuario->podeAutenticar()) {
            return ['ok' => false, 'error' => 'codigo'];
        }

        $pdo = $this->pdo;
        $owns = !$pdo->inTransaction();

        if ($owns) {
            $pdo->beginTransaction();
        }

        try {
            $registro = $this->codigos->findPendenteByUsuario($usuarioId, true);

            if ($registro === null) {
                if ($owns) {
                    $pdo->commit();
                }

                return ['ok' => false, 'error' => 'codigo'];
            }

            if (!$registro->podeValidar(self::CODE_ATTEMPTS)) {
                $this->codigos->marcarUsado($registro->id);

                if ($owns) {
                    $pdo->commit();
                }

                Logger::security('Código de recuperação expirado ou bloqueado.', [
                    'usuario_id' => $usuarioId,
                    'registro_id' => $registro->id,
                    'ip' => $ip,
                ]);

                return ['ok' => false, 'error' => 'codigo'];
            }

            $informado = hash('sha256', $codigo);

            if (!hash_equals($registro->codigoHash, $informado)) {
                $this->codigos->incrementarTentativas($registro->id, self::CODE_ATTEMPTS);

                if ($owns) {
                    $pdo->commit();
                }

                Logger::security('Tentativa inválida de código de recuperação.', [
                    'usuario_id' => $usuarioId,
                    'registro_id' => $registro->id,
                    'ip' => $ip,
                ]);

                return ['ok' => false, 'error' => 'codigo'];
            }

            if ($owns) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            if ($owns && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            Logger::app('Falha ao validar código de recuperação de senha.', [
                'usuario_id' => $usuarioId,
                'erro' => $e->getMessage(),
            ]);

            return ['ok' => false, 'error' => 'erro'];
        }

        // O código só é marcado como usado na transação da troca de senha.
        $this->iniciarSessaoReset($usuarioId, $registro->id);

        Logger::security('Código de recuperação validado.', [
            'usuario_id' => $usuarioId,
            'registro_id' => $registro->id,
            'ip' => $ip,
        ]);

        return ['ok' => true];
    }

    /**
     * Troca a senha e invalida as sessões antigas em uma única transação.
     *
     * @return array{ok:bool,errors:array<string,string>}
     */
    public function redefinir(int $usuarioId, int $codigoId, string $senha): array
    {
        $usuario = $this->usuarios->findById($usuarioId);

        if ($usuario === null || !$usuario->podeAutenticar()) {
            return [
                'ok' => false,
                'errors' => ['geral' => 'Sua sessão expirou. Solicite um novo código.'],
            ];
        }

        $errors = $this->validatePassword($usuario, $senha);

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $pdo = $this->pdo;
        $owns = !$pdo->inTransaction();

        if ($owns) {
            $pdo->beginTransaction();
        }

        try {
            $registro = $this->codigos->findPendenteByIdForUpdate($codigoId, $usuarioId);

            if ($registro === null) {
                if ($owns) {
                    $pdo->commit();
                }

                $this->limparSessaoReset();

                return [
                    'ok' => false,
                    'errors' => ['geral' => 'Sua sessão expirou. Solicite um novo código.'],
                ];
            }

            if (!$this->codigos->marcarUsado($registro->id)) {
                if ($owns) {
                    $pdo->rollBack();
                }

                $this->limparSessaoReset();

                return [
                    'ok' => false,
                    'errors' => ['geral' => 'Código inválido ou expirado.'],
                ];
            }

            $this->usuarios->alterarSenha($usuarioId, $this->hashPassword($senha));

            if ($owns) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            if ($owns && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            Logger::app('Falha ao redefinir senha.', [
                'usuario_id' => $usuarioId,
                'erro' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'errors' => ['geral' => 'Não foi possível redefinir a senha. Tente novamente.'],
            ];
        }

        $this->limparSessaoReset();

        Logger::security('Senha redefinida por recuperação.', [
            'usuario_id' => $usuarioId,
            'registro_id' => $codigoId,
        ]);

        return ['ok' => true, 'errors' => []];
    }

    /**
     * Retorna o usuário dono do e-mail informado, sem diferenciar a resposta
     * pública quando ele não existe.
     */
    public function usuarioIdPorEmail(string $email): int
    {
        return $this->usuarios->findByEmail($email)?->id ?? 0;
    }

    /**
     * Sessão de reset válida ou null. Expira em 15 minutos.
     *
     * @return array{usuario_id:int,codigo_id:int,expira_em:int}|null
     */
    public function obterSessaoReset(): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }

        $reset = $_SESSION['reset'] ?? null;

        if (!is_array($reset)) {
            return null;
        }

        $usuarioId = (int) ($reset['usuario_id'] ?? 0);
        $codigoId = (int) ($reset['codigo_id'] ?? 0);
        $expiraEm = (int) ($reset['expira_em'] ?? 0);

        if ($usuarioId <= 0 || $codigoId <= 0 || $expiraEm <= time()) {
            $this->limparSessaoReset();

            return null;
        }

        return [
            'usuario_id' => $usuarioId,
            'codigo_id' => $codigoId,
            'expira_em' => $expiraEm,
        ];
    }

    public function limparSessaoReset(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['reset']);
        }
    }

    private function iniciarSessaoReset(int $usuarioId, int $codigoId): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            SessionMiddleware::start();
        }

        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        $_SESSION['reset'] = [
            'usuario_id' => $usuarioId,
            'codigo_id' => $codigoId,
            'expira_em' => time() + (self::SESSION_MINUTES * 60),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validatePassword(Usuario $usuario, string $senha): array
    {
        $errors = [];

        if (!PasswordValidator::validate($senha, $usuario->email, $usuario->nome, $usuario->sobrenome)) {
            $errors['nova_senha'] = 'A nova senha não atende à política mínima.';
        }

        if ($usuario->senhaHash() !== '' && password_verify($senha, $usuario->senhaHash())) {
            $errors['nova_senha'] = 'A nova senha não pode ser uma senha antiga.';
        }

        return $errors;
    }

    private function hashPassword(string $senha): string
    {
        $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
        $hash = password_hash($senha, $algorithm);

        if (!is_string($hash) || $hash === '') {
            throw new \RuntimeException('Não foi possível gerar o hash da senha.');
        }

        return $hash;
    }

    private function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function normalizeCode(string $codigo): string
    {
        return preg_replace('/\D+/', '', $codigo) ?? '';
    }

    private function normalizeIp(string $ip): string
    {
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    private function requestKey(string $email, string $ip): string
    {
        return 'recuperacao:e:' . hash('sha256', $email) . ':ip:' . $ip;
    }

    /**
     * @param callable(): void $callback
     */
    private function transaction(callable $callback): void
    {
        $owns = !$this->pdo->inTransaction();

        if ($owns) {
            $this->pdo->beginTransaction();
        }

        try {
            $callback();

            if ($owns) {
                $this->pdo->commit();
            }
        } catch (Throwable $e) {
            if ($owns && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }
}
