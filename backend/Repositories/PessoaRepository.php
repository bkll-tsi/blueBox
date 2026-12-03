<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Pessoa;
use PDO;
use RuntimeException;

/**
 * Única porta de SQL da tabela `negocio_pessoas` (TASK-17).
 *
 * Toda leitura e escrita é escopada por `conta_id` e `negocio_id`. O repositório
 * não abre transação: o PersonService é o dono. A exclusão é física, conforme
 * a regra da tarefa, e devolve a entidade lida na mesma operação.
 */
final class PessoaRepository
{
    private const COLUNAS = 'p.id, p.conta_id, p.negocio_id, p.nome, p.email, p.telefone,
                             p.cargo, p.principal, p.criado_por, p.criado_em';

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * @return array<int, Pessoa>
     */
    public function listByNegocio(int $negocioId, int $contaId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUNAS . '
             FROM negocio_pessoas p
             WHERE p.negocio_id = :negocio_id
               AND p.conta_id = :conta_id
             ORDER BY p.principal DESC, p.nome ASC, p.id ASC'
        );
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();

        $pessoas = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $pessoas[] = Pessoa::fromRow($row);
            }
        }

        return $pessoas;
    }

    public function find(
        int $id,
        int $negocioId,
        int $contaId,
        bool $forUpdate = false
    ): ?Pessoa {
        $sql = 'SELECT ' . self::COLUNAS . '
                FROM negocio_pessoas p
                WHERE p.id = :id
                  AND p.negocio_id = :negocio_id
                  AND p.conta_id = :conta_id
                LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? Pessoa::fromRow($row) : null;
    }

    public function create(
        int $contaId,
        int $negocioId,
        string $nome,
        ?string $email,
        ?string $telefone,
        ?string $cargo,
        bool $principal,
        int $criadoPor
    ): Pessoa {
        $stmt = $this->pdo->prepare(
            'INSERT INTO negocio_pessoas
                (conta_id, negocio_id, nome, email, telefone, cargo, principal, criado_por, criado_em)
             VALUES
                (:conta_id, :negocio_id, :nome, :email, :telefone, :cargo, :principal, :criado_por, NOW())'
        );
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':nome', $nome, PDO::PARAM_STR);
        $stmt->bindValue(':email', $email, $email === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':telefone', $telefone, $telefone === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':cargo', $cargo, $cargo === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':principal', $principal ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':criado_por', $criadoPor, PDO::PARAM_INT);
        $stmt->execute();

        $id = (int) $this->pdo->lastInsertId();
        $pessoa = $this->find($id, $negocioId, $contaId);

        if ($pessoa === null) {
            throw new RuntimeException('Pessoa criada não encontrada.');
        }

        return $pessoa;
    }

    public function unsetPrincipal(int $negocioId, int $contaId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE negocio_pessoas
             SET principal = 0
             WHERE negocio_id = :negocio_id
               AND conta_id = :conta_id
               AND principal = 1'
        );
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function delete(int $id, int $negocioId, int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM negocio_pessoas
             WHERE id = :id
               AND negocio_id = :negocio_id
               AND conta_id = :conta_id'
        );
        $stmt->execute([
            'id' => $id,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
        ]);

        return $stmt->rowCount() > 0;
    }
}
