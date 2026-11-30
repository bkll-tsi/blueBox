<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Mail\MailService;
use App\Repositories\UsuarioRepository;
use App\Support\Logger;
use App\Support\RateLimit;
use App\Support\Str;
use PDO;

/**
 * Geração, validação e reenvio do código de confirmação de e-mail.
 *
 * Regras: 6 dígitos, hash SHA-256, validade de 30 min, 5 tentativas e uso único.
 */
final class EmailConfirmationService
{
    private PDO $pdo;
    private MailService $mail;
    private UsuarioRepository $usuarios;

    public function __construct(?PDO $pdo = null, ?MailService $mail = null, ?UsuarioRepository $usuarios = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
        $this->mail = $mail ?? new MailService();
        $this->usuarios = $usuarios ?? new UsuarioRepository($this->pdo);
    }

    /**
     * Gera um novo código, invalida os anteriores e persiste o hash.
     *
     * @return string código em claro, apenas para envio por e-mail
     */
    public function gerar(int $usuarioId, ?string $ip = null): string
    {
        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $hash = hash('sha256', $codigo);
        $minutos = max(1, (int) config('app.email_code_minutes', 30));
        $ip = $ip !== null && strlen($ip) <= 45 ? $ip : null;

        $this->pdo->prepare(
            'UPDATE confirmacao_email SET usado_em = NOW()
             WHERE usuario_id = :usuario_id AND usado_em IS NULL'
        )->execute(['usuario_id' => $usuarioId]);

        $sql = 'INSERT INTO confirmacao_email (usuario_id, codigo_hash, expira_em, tentativas, ip)
                VALUES (:usuario_id, :codigo_hash, DATE_ADD(NOW(), INTERVAL ' . $minutos . ' MINUTE), 0, :ip)';

        $this->pdo->prepare($sql)->execute([
            'usuario_id' => $usuarioId,
            'codigo_hash' => $hash,
            'ip' => $ip,
        ]);

        return $codigo;
    }

    /**
     * Valida o código ativo mais recente do usuário.
     * Em caso de sucesso, marca usado_em na mesma transação do chamador.
     */
    public function validar(int $usuarioId, string|array|null $codigo): bool
    {
        if (is_array($codigo)) {
            $codigo = implode('', array_map(static fn ($part) => Str::digits((string) $part), $codigo));
        }

        $codigo = Str::digits((string) $codigo);
        if (strlen($codigo) !== 6) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'SELECT id, codigo_hash, tentativas, (expira_em <= NOW()) AS expirado
             FROM confirmacao_email
             WHERE usuario_id = :usuario_id AND usado_em IS NULL
             ORDER BY id DESC
             LIMIT 1
             FOR UPDATE'
        );
        $stmt->execute(['usuario_id' => $usuarioId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return false;
        }

        $maxTentativas = max(1, (int) config('app.email_code_attempts', 5));
        $tentativas = (int) ($row['tentativas'] ?? 0);
        $expirado = (int) ($row['expirado'] ?? 0) === 1;

        if ($expirado || $tentativas >= $maxTentativas) {
            $this->pdo->prepare('UPDATE confirmacao_email SET usado_em = NOW() WHERE id = :id AND usado_em IS NULL')
                ->execute(['id' => (int) $row['id']]);
            return false;
        }

        $informado = hash('sha256', $codigo);
        $armazenado = (string) ($row['codigo_hash'] ?? '');

        if (hash_equals($armazenado, $informado)) {
            $update = $this->pdo->prepare(
                'UPDATE confirmacao_email SET usado_em = NOW()
                 WHERE id = :id AND usado_em IS NULL'
            );
            $update->execute(['id' => (int) $row['id']]);

            return $update->rowCount() === 1;
        }

        $sql = 'UPDATE confirmacao_email
                SET tentativas = tentativas + 1,
                    usado_em = IF(tentativas + 1 >= ' . $maxTentativas . ', NOW(), usado_em)
                WHERE id = :id AND usado_em IS NULL';
        $this->pdo->prepare($sql)->execute(['id' => (int) $row['id']]);

        return false;
    }

    /**
     * Reenvia o código respeitando 5 reenvios por dia por usuário.
     *
     * @return array{ok:bool,sent:bool,reason:string,retry_after?:int}
     */
    public function reenviar(int $usuarioId, ?string $ip = null): array
    {
        $limit = RateLimit::hit('confirmacao:reenvio:' . $usuarioId, max(1, (int) config('app.email_code_resend_per_day', 5)), 86400);

        if (!$limit['allowed']) {
            return [
                'ok' => false,
                'sent' => false,
                'reason' => 'rate_limited',
                'retry_after' => $limit['retry_after'],
            ];
        }

        $usuario = $this->usuarios->findById($usuarioId);

        if ($usuario === null || !$usuario->status->isPendente()) {
            // Resposta neutra: não revela se o e-mail existe ou já foi confirmado.
            return ['ok' => true, 'sent' => false, 'reason' => 'not_pending'];
        }

        $codigo = $this->gerar($usuarioId, $ip);
        $sent = $this->mail->send(
            $usuario->email,
            'Seu novo código de confirmação — Blue Box',
            'confirmacao-email',
            [
                'nome' => $usuario->nome,
                'codigo' => $codigo,
                'expira_minutos' => (int) config('app.email_code_minutes', 30),
            ]
        );

        if (!$sent) {
            Logger::app('Falha ao enviar novo código de confirmação.', ['usuario_id' => $usuarioId]);
        }

        return ['ok' => true, 'sent' => $sent, 'reason' => $sent ? 'sent' : 'mail_failed'];
    }
}
