<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\RecuperacaoSenha;
use DateTimeImmutable;
use PDO;

/**
 * Única porta de entrada/saída da tabela recuperacao_senha.
 *
 * Não abre transação: o PasswordResetService é o dono do caso de uso.
 */
final class RecuperacaoSenhaRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    public function create(
        int $usuarioId,
        string $codigoHash,
        DateTimeImmutable $expiraEm,
        ?string $ip = null
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO recuperacao_senha (usuario_id, codigo_hash, expira_em, tentativas, ip)
             VALUES (:usuario_id, :codigo_hash, :expira_em, 0, :ip)'
        );
        $stmt->execute([
            'usuario_id' => $usuarioId,
            'codigo_hash' => $codigoHash,
            'expira_em' => $expiraEm->format('Y-m-d H:i:s'),
            'ip' => $ip,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Invalida todos os códigos ainda pendentes do usuário (reenvio).
     */
    public function invalidarPendentes(int $usuarioId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE recuperacao_senha
             SET usado_em = NOW()
             WHERE usuario_id = :usuario_id AND usado_em IS NULL'
        );
        $stmt->execute(['usuario_id' => $usuarioId]);
    }

    /**
     * Código pendente mais recente do usuário.
     */
    public function findPendenteByUsuario(int $usuarioId, bool $forUpdate = false): ?RecuperacaoSenha
    {
        $sql = 'SELECT ' . $this->columns() . '
                FROM recuperacao_senha
                WHERE usuario_id = :usuario_id AND usado_em IS NULL
                ORDER BY id DESC
                LIMIT 1' . ($forUpdate ? ' FOR UPDATE' : '');

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['usuario_id' => $usuarioId]);

        return $this->hydrate($stmt->fetch(PDO::FETCH_ASSOC));
    }

    /**
     * Busca um código específico do usuário dentro da transação de troca de senha.
     */
    public function findPendenteByIdForUpdate(int $id, int $usuarioId): ?RecuperacaoSenha
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . $this->columns() . '
             FROM recuperacao_senha
             WHERE id = :id AND usuario_id = :usuario_id AND usado_em IS NULL
             LIMIT 1 FOR UPDATE'
        );
        $stmt->execute(['id' => $id, 'usuario_id' => $usuarioId]);

        return $this->hydrate($stmt->fetch(PDO::FETCH_ASSOC));
    }

    /**
     * Marca o código como usado. Retorna false quando ele já foi consumido
     * por outra requisição concorrente.
     */
    public function marcarUsado(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE recuperacao_senha
             SET usado_em = NOW()
             WHERE id = :id AND usado_em IS NULL'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Incrementa a tentativa e invalida o código ao atingir o limite.
     */
    public function incrementarTentativas(int $id, int $maxTentativas): void
    {
        $max = max(1, $maxTentativas);
        // usado_em é avaliado antes do incremento para bloquear exatamente na 5ª falha.
        $stmt = $this->pdo->prepare(
            'UPDATE recuperacao_senha
             SET usado_em = IF(tentativas + 1 >= ' . $max . ', NOW(), usado_em),
                 tentativas = tentativas + 1
             WHERE id = :id AND usado_em IS NULL'
        );
        $stmt->execute(['id' => $id]);
    }

    private function columns(): string
    {
        return 'id, usuario_id, codigo_hash, expira_em, tentativas, usado_em, ip, criado_em';
    }

    private function hydrate(mixed $row): ?RecuperacaoSenha
    {
        return is_array($row) ? RecuperacaoSenha::fromRow($row) : null;
    }
}
