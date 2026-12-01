<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Convite;
use App\Models\Enums\StatusConvite;
use PDO;

/**
 * Única porta de SQL da tabela convites.
 * Não abre nem confirma transação — o service é o dono.
 */
final class ConviteRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    public function findByTokenHash(string $tokenHash): ?Convite
    {
        return $this->findByHash($tokenHash, false, null);
    }

    /**
     * Relê o convite já travado, qualquer status, para explicar a recusa.
     */
    public function findByTokenHashForUpdate(string $tokenHash): ?Convite
    {
        return $this->findByHash($tokenHash, true, null);
    }

    /**
     * Só o convite pendente e ainda dentro do prazo. 404 do aceite se não achar.
     */
    public function findPendenteForUpdate(string $tokenHash): ?Convite
    {
        return $this->findByHash($tokenHash, true, StatusConvite::Pendente);
    }

    /**
     * Expira convites vencidos da conta. Deve rodar dentro da transação que travou a conta.
     */
    public function expirarVencidos(int $contaId): int
    {
        $stmt = $this->pdo->prepare(
            'UPDATE convites
             SET status = :expirado, atualizado_em = NOW()
             WHERE conta_id = :conta_id
               AND status = :pendente
               AND expira_em <= NOW()'
        );
        $stmt->execute([
            'expirado' => StatusConvite::Expirado->value,
            'conta_id' => $contaId,
            'pendente' => StatusConvite::Pendente->value,
        ]);

        return $stmt->rowCount();
    }

    /**
     * Consome o convite. Retorna false se outra transação já o tiver aceitado.
     */
    public function marcarAceito(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE convites
             SET status = :aceito, aceito_em = NOW(), atualizado_em = NOW()
             WHERE id = :id AND status = :pendente'
        );
        $stmt->execute([
            'aceito' => StatusConvite::Aceito->value,
            'id' => $id,
            'pendente' => StatusConvite::Pendente->value,
        ]);

        return $stmt->rowCount() > 0;
    }

    private function findByHash(string $tokenHash, bool $forUpdate, ?StatusConvite $status): ?Convite
    {
        $sql = 'SELECT ' . $this->columns() . '
                FROM convites cv
                INNER JOIN contas ct ON ct.id = cv.conta_id
                WHERE cv.token_hash = :token_hash';

        $params = ['token_hash' => $tokenHash];

        if ($status !== null) {
            $sql .= ' AND cv.status = :status AND cv.expira_em > NOW()';
            $params['status'] = $status->value;
        }

        $sql .= ' LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? Convite::fromRow($row) : null;
    }

    private function columns(): string
    {
        return 'cv.id, cv.conta_id, cv.email, cv.nome, cv.token_hash, cv.status,
                cv.expira_em, cv.vaga_reservada, cv.aceito_em,
                ct.nome_empresa, ct.status_conta, ct.trial_fim, ct.plano_codigo,
                ct.excluido_em AS conta_excluida_em';
    }
}
