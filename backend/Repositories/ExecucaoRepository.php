<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\ExecucaoServico;
use PDO;

/**
 * Única porta de SQL das execuções de serviço.
 *
 * Todas as consultas são escopadas por conta_id. O repositório não abre nem
 * confirma transação: o ExecutionService é o dono.
 *
 * A listagem, os contadores e as transições de status pertencem à TASK-19;
 * aqui ficam apenas a leitura idempotente por negócio e a criação automática
 * feita ao ganhar um negócio (TASK-18).
 */
final class ExecucaoRepository
{
    private const COLUNAS = 'e.id, e.conta_id, e.negocio_id, e.servico_id, e.cliente_id,
                             e.responsavel_id, e.status, e.prazo, e.iniciado_em, e.concluido_em,
                             e.observacoes, e.criado_em';

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    public function findByNegocio(int $negocioId, int $contaId, bool $forUpdate = false): ?ExecucaoServico
    {
        $sql = 'SELECT ' . self::COLUNAS . '
                FROM execucoes_servico e
                WHERE e.negocio_id = :negocio_id
                  AND e.conta_id = :conta_id
                LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? ExecucaoServico::fromRow($row) : null;
    }

    public function create(
        int $contaId,
        int $negocioId,
        int $servicoId,
        int $clienteId,
        int $responsavelId,
        string $status,
        ?string $prazo,
        ?string $observacoes
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO execucoes_servico
                (conta_id, negocio_id, servico_id, cliente_id, responsavel_id, status,
                 prazo, observacoes)
             VALUES
                (:conta_id, :negocio_id, :servico_id, :cliente_id, :responsavel_id, :status,
                 :prazo, :observacoes)'
        );
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':servico_id', $servicoId, PDO::PARAM_INT);
        $stmt->bindValue(':cliente_id', $clienteId, PDO::PARAM_INT);
        $stmt->bindValue(':responsavel_id', $responsavelId, PDO::PARAM_INT);
        $stmt->bindValue(':status', $status, PDO::PARAM_STR);
        $stmt->bindValue(':prazo', $prazo, $prazo === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':observacoes', $observacoes, $observacoes === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }
}
