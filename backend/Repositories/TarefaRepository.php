<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Tarefa;
use PDO;

/**
 * Única porta de SQL da tabela de tarefas.
 *
 * Toda leitura/escrita é escopada por `conta_id` e `negocio_id`. O repositório
 * não abre nem confirma transação: o TaskService é o dono.
 */
final class TarefaRepository
{
    private const COLUNAS = 't.id, t.conta_id, t.negocio_id, t.titulo, t.descricao, t.prazo,
                             t.status, t.responsavel_id, t.criado_por, t.concluido_em,
                             t.criado_em, t.atualizado_em,
                             u.nome AS responsavel_nome, u.sobrenome AS responsavel_sobrenome';

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * Lista todas as tarefas do negócio.
     *
     * Pendentes primeiro, por prazo ascendente (sem prazo por último); depois
     * concluídas e canceladas. Tarefas canceladas continuam visíveis porque
     * preservam o histórico e a Agenda.
     *
     * @return array<int, Tarefa>
     */
    public function listByNegocio(int $negocioId, int $contaId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUNAS . '
             FROM tarefas t
             JOIN usuarios u
               ON u.id = t.responsavel_id
              AND u.conta_id = t.conta_id
             WHERE t.negocio_id = :negocio_id
               AND t.conta_id = :conta_id
             ORDER BY CASE WHEN t.status = \'pendente\' THEN 0 ELSE 1 END,
                      CASE WHEN t.prazo IS NULL THEN 1 ELSE 0 END,
                      t.prazo ASC,
                      t.criado_em DESC,
                      t.id DESC'
        );
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();

        $tarefas = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $tarefas[] = Tarefa::fromRow($row);
            }
        }

        return $tarefas;
    }

    public function find(
        int $id,
        int $negocioId,
        int $contaId,
        bool $forUpdate = false
    ): ?Tarefa {
        $sql = 'SELECT ' . self::COLUNAS . '
                FROM tarefas t
                JOIN usuarios u
                  ON u.id = t.responsavel_id
                 AND u.conta_id = t.conta_id
                WHERE t.id = :id
                  AND t.negocio_id = :negocio_id
                  AND t.conta_id = :conta_id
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

        return is_array($row) ? Tarefa::fromRow($row) : null;
    }

    public function create(
        int $contaId,
        int $negocioId,
        string $titulo,
        ?string $descricao,
        ?string $prazo,
        string $status,
        int $responsavelId,
        int $criadoPor
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO tarefas
                (conta_id, negocio_id, titulo, descricao, prazo, status, responsavel_id, criado_por)
             VALUES
                (:conta_id, :negocio_id, :titulo, :descricao, :prazo, :status, :responsavel_id, :criado_por)'
        );
        $stmt->execute([
            'conta_id' => $contaId,
            'negocio_id' => $negocioId,
            'titulo' => $titulo,
            'descricao' => $descricao,
            'prazo' => $prazo,
            'status' => $status,
            'responsavel_id' => $responsavelId,
            'criado_por' => $criadoPor,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(
        int $id,
        int $negocioId,
        int $contaId,
        string $titulo,
        ?string $descricao,
        ?string $prazo,
        int $responsavelId
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE tarefas
             SET titulo = :titulo,
                 descricao = :descricao,
                 prazo = :prazo,
                 responsavel_id = :responsavel_id,
                 atualizado_em = NOW()
             WHERE id = :id
               AND negocio_id = :negocio_id
               AND conta_id = :conta_id'
        );
        $stmt->execute([
            'titulo' => $titulo,
            'descricao' => $descricao,
            'prazo' => $prazo,
            'responsavel_id' => $responsavelId,
            'id' => $id,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function updateStatus(
        int $id,
        int $negocioId,
        int $contaId,
        string $status,
        ?string $concluidoEm
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE tarefas
             SET status = :status,
                 concluido_em = :concluido_em,
                 atualizado_em = NOW()
             WHERE id = :id
               AND negocio_id = :negocio_id
               AND conta_id = :conta_id'
        );
        $stmt->execute([
            'status' => $status,
            'concluido_em' => $concluidoEm,
            'id' => $id,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Cancelamento lógico usado pela transição de status.
     */
    public function cancel(int $id, int $negocioId, int $contaId): bool
    {
        return $this->updateStatus(
            $id,
            $negocioId,
            $contaId,
            Tarefa::STATUS_CANCELADA,
            null
        );
    }

    /**
     * Exclusão física da tarefa, sempre escopada pela conta e pelo negócio.
     */
    public function delete(int $id, int $negocioId, int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM tarefas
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
