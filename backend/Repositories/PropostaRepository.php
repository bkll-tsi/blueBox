<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Proposta;
use App\Support\Money;
use PDO;
use RuntimeException;

/**
 * Única porta de SQL da tabela `propostas`.
 *
 * Toda leitura e escrita é escopada por `conta_id` e `negocio_id`. O repositório
 * não abre transação: o ProposalService é o dono. As propostas são ordenadas da
 * mais recente para a mais antiga para preservar o histórico natural.
 */
final class PropostaRepository
{
    private const COLUNAS_BASE = 'p.id, p.conta_id, p.negocio_id, p.descricao, p.condicao_pagamento,
                                  p.itens_json, p.desconto_percentual, p.custo_estimado,
                                  p.criado_por, p.criado_em, p.excluido_em,
                                  p.aprovacao_status, p.aprovacao_solicitada_por, p.aprovacao_solicitada_em,
                                  p.aprovacao_decidida_por, p.aprovacao_decidida_em, p.aprovacao_motivo,
                                  u.nome AS autor_nome, u.sobrenome AS autor_sobrenome,
                                  us.nome AS solicitante_nome, us.sobrenome AS solicitante_sobrenome,
                                  ud.nome AS decisor_nome, ud.sobrenome AS decisor_sobrenome,
                                  n.titulo AS negocio_titulo, c.nome AS cliente_nome';

    private const JOINS = 'LEFT JOIN usuarios u
                                ON u.id = p.criado_por
                               AND u.conta_id = p.conta_id
                           LEFT JOIN usuarios us
                                ON us.id = p.aprovacao_solicitada_por
                               AND us.conta_id = p.conta_id
                           LEFT JOIN usuarios ud
                                ON ud.id = p.aprovacao_decidida_por
                               AND ud.conta_id = p.conta_id
                           JOIN negocios n
                                ON n.id = p.negocio_id
                               AND n.conta_id = p.conta_id
                           LEFT JOIN clientes c
                                ON c.id = n.cliente_id
                               AND c.conta_id = n.conta_id';

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * @return array<int, Proposta>
     */
    public function listByNegocio(int $negocioId, int $contaId, bool $incluirValor = true): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . $this->columns($incluirValor) . '
             FROM propostas p
             ' . self::JOINS . '
             WHERE p.negocio_id = :negocio_id
               AND p.conta_id = :conta_id
               AND p.excluido_em IS NULL
               AND n.excluido_em IS NULL
             ORDER BY p.criado_em DESC, p.id DESC'
        );
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();

        return $this->hydrateMany($stmt);
    }

    /**
     * Solicitações pendentes para o administrador da conta.
     *
     * @return array<int, Proposta>
     */
    public function pendingApprovals(int $contaId, int $limit = 20): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . $this->columns(true) . '
             FROM propostas p
             ' . self::JOINS . '
             WHERE p.conta_id = :conta_id
               AND p.aprovacao_status = :status
               AND p.excluido_em IS NULL
               AND n.excluido_em IS NULL
             ORDER BY p.aprovacao_solicitada_em DESC, p.id DESC
             LIMIT :limite'
        );
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':status', Proposta::APROVACAO_PENDENTE, PDO::PARAM_STR);
        $stmt->bindValue(':limite', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $this->hydrateMany($stmt);
    }

    /**
     * Atividades de aprovação do convidado que fez a solicitação.
     *
     * @return array<int, Proposta>
     */
    public function approvalActivitiesByRequester(int $contaId, int $usuarioId, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . $this->columns(false) . '
             FROM propostas p
             ' . self::JOINS . '
             WHERE p.conta_id = :conta_id
               AND p.aprovacao_solicitada_por = :usuario_id
               AND p.aprovacao_status IS NOT NULL
               AND p.excluido_em IS NULL
               AND n.excluido_em IS NULL
             ORDER BY COALESCE(p.aprovacao_decidida_em, p.aprovacao_solicitada_em) DESC, p.id DESC
             LIMIT :limite'
        );
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue(':limite', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $this->hydrateMany($stmt);
    }

    public function find(
        int $id,
        int $negocioId,
        int $contaId,
        bool $incluirValor = true,
        bool $forUpdate = false
    ): ?Proposta {
        $sql = 'SELECT ' . $this->columns($incluirValor) . '
                FROM propostas p
                ' . self::JOINS . '
                WHERE p.id = :id
                  AND p.negocio_id = :negocio_id
                  AND p.conta_id = :conta_id
                  AND p.excluido_em IS NULL
                  AND n.excluido_em IS NULL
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

        return is_array($row) ? Proposta::fromRow($row) : null;
    }

    public function create(
        int $contaId,
        int $negocioId,
        string $descricao,
        ?string $condicaoPagamento,
        ?int $valorCentavos,
        ?string $itensJson,
        float $descontoPercentual,
        ?int $custoCentavos,
        int $criadoPor
    ): Proposta {
        $stmt = $this->pdo->prepare(
            'INSERT INTO propostas
                (conta_id, negocio_id, descricao, condicao_pagamento, valor, itens_json,
                 desconto_percentual, custo_estimado, criado_por)
             VALUES
                (:conta_id, :negocio_id, :descricao, :condicao_pagamento, :valor, :itens_json,
                 :desconto_percentual, :custo_estimado, :criado_por)'
        );
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':descricao', $descricao, PDO::PARAM_STR);
        $stmt->bindValue(
            ':condicao_pagamento',
            $condicaoPagamento,
            $condicaoPagamento === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $stmt->bindValue(
            ':valor',
            Money::decimal($valorCentavos),
            $valorCentavos === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $stmt->bindValue(
            ':itens_json',
            $itensJson,
            $itensJson === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $stmt->bindValue(':desconto_percentual', number_format($descontoPercentual, 2, '.', ''), PDO::PARAM_STR);
        $stmt->bindValue(
            ':custo_estimado',
            Money::decimal($custoCentavos),
            $custoCentavos === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $stmt->bindValue(':criado_por', $criadoPor, PDO::PARAM_INT);
        $stmt->execute();

        $id = (int) $this->pdo->lastInsertId();
        $proposta = $this->find($id, $negocioId, $contaId);

        if ($proposta === null) {
            throw new RuntimeException('Proposta criada não encontrada.');
        }

        return $proposta;
    }

    public function requestApproval(
        int $id,
        int $negocioId,
        int $contaId,
        int $solicitanteId
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE propostas
             SET aprovacao_status = :status,
                 aprovacao_solicitada_por = :solicitante_id,
                 aprovacao_solicitada_em = NOW(),
                 aprovacao_decidida_por = NULL,
                 aprovacao_decidida_em = NULL,
                 aprovacao_motivo = NULL,
                 atualizado_em = NOW()
             WHERE id = :id
               AND negocio_id = :negocio_id
               AND conta_id = :conta_id
               AND excluido_em IS NULL
               AND (aprovacao_status IS NULL OR aprovacao_status = :recusada)'
        );
        $stmt->bindValue(':status', Proposta::APROVACAO_PENDENTE, PDO::PARAM_STR);
        $stmt->bindValue(':solicitante_id', $solicitanteId, PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':recusada', Proposta::APROVACAO_RECUSADA, PDO::PARAM_STR);

        return $stmt->execute() && $stmt->rowCount() > 0;
    }

    public function decideApproval(
        int $id,
        int $negocioId,
        int $contaId,
        int $administradorId,
        string $status,
        ?string $motivo
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE propostas
             SET aprovacao_status = :status,
                 aprovacao_decidida_por = :administrador_id,
                 aprovacao_decidida_em = NOW(),
                 aprovacao_motivo = :motivo,
                 atualizado_em = NOW()
             WHERE id = :id
               AND negocio_id = :negocio_id
               AND conta_id = :conta_id
               AND excluido_em IS NULL
               AND aprovacao_status = :pendente'
        );
        $stmt->bindValue(':status', $status, PDO::PARAM_STR);
        $stmt->bindValue(':administrador_id', $administradorId, PDO::PARAM_INT);
        $stmt->bindValue(':motivo', $motivo, $motivo === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':pendente', Proposta::APROVACAO_PENDENTE, PDO::PARAM_STR);

        return $stmt->execute() && $stmt->rowCount() > 0;
    }

    private function columns(bool $incluirValor): string
    {
        return self::COLUNAS_BASE . ($incluirValor ? ', p.valor' : '');
    }

    /**
     * @return array<int, Proposta>
     */
    private function hydrateMany(\PDOStatement $stmt): array
    {
        $propostas = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $propostas[] = Proposta::fromRow($row);
            }
        }

        return $propostas;
    }
}
