<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Conta;
use App\Models\Enums\StatusConta;
use App\Models\PorteHistorico;
use PDO;

/**
 * Única porta de entrada/saída da tabela contas.
 */
final class ContaRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    public function find(int $id): ?Conta
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nome_empresa, cnpj, segmento, porte, ramo_atividade, cidade, uf,
                    status_conta, plano_codigo, trial_inicio, trial_fim, ativo_desde,
                    exclusao_solicitada_em
             FROM contas
             WHERE id = :id AND excluido_em IS NULL
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);

        return $this->hydrate($stmt->fetch(PDO::FETCH_ASSOC));
    }

    public function findForUpdate(int $id): ?Conta
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nome_empresa, cnpj, segmento, porte, ramo_atividade, cidade, uf,
                    status_conta, plano_codigo, trial_inicio, trial_fim, ativo_desde,
                    exclusao_solicitada_em
             FROM contas
             WHERE id = :id AND excluido_em IS NULL
             LIMIT 1 FOR UPDATE'
        );
        $stmt->execute(['id' => $id]);

        return $this->hydrate($stmt->fetch(PDO::FETCH_ASSOC));
    }

    public function create(
        string $nomeEmpresa,
        string $cnpj,
        string $segmento,
        string $porte,
        string $ramoAtividade,
        string $cidade,
        string $uf
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO contas
                (nome_empresa, cnpj, segmento, porte, ramo_atividade, cidade, uf, status_conta, trial_inicio, trial_fim)
             VALUES
                (:nome_empresa, :cnpj, :segmento, :porte, :ramo_atividade, :cidade, :uf, :status, NULL, NULL)'
        );
        $stmt->execute([
            'nome_empresa' => $nomeEmpresa,
            'cnpj' => $cnpj,
            'segmento' => $segmento,
            'porte' => $porte,
            'ramo_atividade' => $ramoAtividade,
            'cidade' => $cidade,
            'uf' => $uf,
            'status' => StatusConta::Trial->value,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Atualiza somente os dados cadastrais editáveis pelo administrador.
     */
    public function updateDados(
        int $id,
        string $nomeEmpresa,
        string $cnpj,
        string $segmento,
        string $cidade,
        string $uf
    ): void {
        $stmt = $this->pdo->prepare(
            'UPDATE contas
             SET nome_empresa = :nome_empresa,
                 cnpj = :cnpj,
                 segmento = :segmento,
                 cidade = :cidade,
                 uf = :uf,
                 atualizado_em = NOW()
             WHERE id = :id AND excluido_em IS NULL'
        );
        $stmt->execute([
            'nome_empresa' => $nomeEmpresa,
            'cnpj' => $cnpj,
            'segmento' => $segmento,
            'cidade' => $cidade,
            'uf' => $uf,
            'id' => $id,
        ]);
    }

    /**
     * Atualiza porte e o plano derivado. O plano é nulo enquanto a conta está no trial.
     */
    public function updatePorte(int $id, string $porte, ?string $planoCodigo): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE contas
             SET porte = :porte,
                 plano_codigo = :plano_codigo,
                 atualizado_em = NOW()
             WHERE id = :id AND excluido_em IS NULL'
        );
        $stmt->execute([
            'porte' => $porte,
            'plano_codigo' => $planoCodigo,
            'id' => $id,
        ]);
    }

    public function iniciarTrial(int $id, int $dias): void
    {
        $dias = max(1, $dias);

        $stmt = $this->pdo->prepare(
            'UPDATE contas
             SET status_conta = :status,
                 trial_inicio = NOW(),
                 trial_fim = DATE_ADD(NOW(), INTERVAL ' . $dias . ' DAY),
                 atualizado_em = NOW()
             WHERE id = :id'
        );
        $stmt->execute(['status' => StatusConta::Trial->value, 'id' => $id]);
    }

    /**
     * Contas em trial cujo prazo já venceu. A transição e a auditoria são
     * responsabilidade do service.
     *
     * @return array<int, Conta>
     */
    public function findTrialVencidos(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nome_empresa, cnpj, segmento, porte, ramo_atividade, cidade, uf,
                    status_conta, plano_codigo, trial_inicio, trial_fim, ativo_desde,
                    exclusao_solicitada_em
             FROM contas
             WHERE status_conta = :status
               AND trial_fim IS NOT NULL
               AND trial_fim < NOW()
               AND excluido_em IS NULL
             ORDER BY trial_fim ASC, id ASC'
        );
        $stmt->execute(['status' => StatusConta::Trial->value]);

        $contas = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            $contas[] = Conta::fromRow($row, (int) $row['id']);
        }

        return $contas;
    }

    /**
     * Bloqueia uma conta apenas se ela ainda estiver em trial vencido.
     */
    public function bloquearTrialVencido(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE contas
             SET status_conta = :novo_status, atualizado_em = NOW()
             WHERE id = :id
               AND status_conta = :status_atual
               AND trial_fim IS NOT NULL
               AND trial_fim < NOW()
               AND excluido_em IS NULL'
        );
        $stmt->execute([
            'novo_status' => StatusConta::Bloqueado->value,
            'id' => $id,
            'status_atual' => StatusConta::Trial->value,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Ativa o plano contratado manualmente. Contas excluídas nunca são
     * reativadas por esta rotina.
     */
    public function ativarPlano(int $id, string $planoCodigo): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE contas
             SET status_conta = :status,
                 plano_codigo = :plano_codigo,
                 ativo_desde = NOW(),
                 atualizado_em = NOW()
             WHERE id = :id
               AND status_conta IN (:status_trial, :status_bloqueado, :status_ativo)
               AND excluido_em IS NULL'
        );
        $stmt->execute([
            'status' => StatusConta::Ativo->value,
            'plano_codigo' => $planoCodigo,
            'id' => $id,
            'status_trial' => StatusConta::Trial->value,
            'status_bloqueado' => StatusConta::Bloqueado->value,
            'status_ativo' => StatusConta::Ativo->value,
        ]);
    }

    public function cnpjExists(string $cnpj, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT 1 FROM contas WHERE cnpj = :cnpj';
        $params = ['cnpj' => $cnpj];

        if ($ignoreId !== null) {
            $sql .= ' AND id <> :ignore_id';
            $params['ignore_id'] = $ignoreId;
        }

        $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Insere o histórico no mesmo commit da alteração da conta.
     */
    public function registrarPorteHistorico(
        int $contaId,
        string $porteAnterior,
        string $porteNovo,
        string $ramoAnterior,
        string $ramoNovo,
        int $usuariosAtivos,
        int $convitesPendentes,
        string $dadosRevalidadosEm,
        ?int $alteradoPor
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO porte_historico
                (conta_id, porte_anterior, porte_novo, ramo_anterior, ramo_novo,
                 usuarios_ativos, convites_pendentes, dados_revalidados_em, alterado_por)
             VALUES
                (:conta_id, :porte_anterior, :porte_novo, :ramo_anterior, :ramo_novo,
                 :usuarios_ativos, :convites_pendentes, :dados_revalidados_em, :alterado_por)'
        );
        $stmt->execute([
            'conta_id' => $contaId,
            'porte_anterior' => $porteAnterior,
            'porte_novo' => $porteNovo,
            'ramo_anterior' => $ramoAnterior,
            'ramo_novo' => $ramoNovo,
            'usuarios_ativos' => $usuariosAtivos,
            'convites_pendentes' => $convitesPendentes,
            'dados_revalidados_em' => $dadosRevalidadosEm,
            'alterado_por' => $alteradoPor,
        ]);
    }

    /**
     * @return array<int, PorteHistorico>
     */
    public function historicoRecente(int $contaId, int $limite = 10): array
    {
        $limite = max(1, min(50, $limite));

        $stmt = $this->pdo->prepare(
            'SELECT h.id, h.conta_id, h.porte_anterior, h.porte_novo, h.ramo_anterior,
                    h.ramo_novo, h.usuarios_ativos, h.convites_pendentes,
                    h.dados_revalidados_em, h.alterado_por,
                    CONCAT_WS(" ", u.nome, u.sobrenome) AS alterado_por_nome
             FROM porte_historico h
             LEFT JOIN usuarios u ON u.id = h.alterado_por
             WHERE h.conta_id = :conta_id
             ORDER BY h.dados_revalidados_em DESC, h.id DESC
             LIMIT ' . $limite
        );
        $stmt->execute(['conta_id' => $contaId]);

        $historico = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            $historico[] = PorteHistorico::fromRow($row);
        }

        return $historico;
    }

    private function hydrate(mixed $row): ?Conta
    {
        if (!is_array($row)) {
            return null;
        }

        return Conta::fromRow($row, (int) $row['id']);
    }
}
