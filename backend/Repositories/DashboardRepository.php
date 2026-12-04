<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\DTO\DashboardActivity;
use App\DTO\DashboardLossReason;
use App\Models\Enums\EtapaNegocio;
use App\Models\Negocio;
use App\Support\Money;
use DateTimeImmutable;
use PDO;

/**
 * Agregações do painel de gestão (TASK-20).
 *
 * Toda consulta é escopada por `conta_id` e usa prepared statements. Os
 * métodos financeiros só devem ser chamados pelo service quando o usuário for
 * administrador: a projeção de colaborador não soma `valor` em nenhum ponto.
 */
final class DashboardRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * @return array{faturamento_centavos:int,ganhos:int}
     */
    public function faturamentoMes(int $contaId, string $inicio, string $fim): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(valor), 0) AS faturamento,
                    COUNT(*) AS ganhos
             FROM negocios
             WHERE conta_id = :conta_id
               AND status = :status
               AND excluido_em IS NULL
               AND data_fechamento >= :inicio
               AND data_fechamento < :fim"
        );
        $this->bind($stmt, [
            'conta_id' => $contaId,
            'status' => Negocio::STATUS_GANHO,
            'inicio' => $inicio,
            'fim' => $fim,
        ]);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'faturamento_centavos' => Money::fromDecimal((string) ($row['faturamento'] ?? '0.00')) ?? 0,
            'ganhos' => (int) ($row['ganhos'] ?? 0),
        ];
    }

    public function ganhosMes(int $contaId, string $inicio, string $fim): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM negocios
             WHERE conta_id = :conta_id
               AND status = :status
               AND excluido_em IS NULL
               AND data_fechamento >= :inicio
               AND data_fechamento < :fim'
        );
        $this->bind($stmt, [
            'conta_id' => $contaId,
            'status' => Negocio::STATUS_GANHO,
            'inicio' => $inicio,
            'fim' => $fim,
        ]);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function novosLeadsMes(int $contaId, string $inicio, string $fim): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM negocios
             WHERE conta_id = :conta_id
               AND excluido_em IS NULL
               AND criado_em >= :inicio
               AND criado_em < :fim'
        );
        $this->bind($stmt, [
            'conta_id' => $contaId,
            'inicio' => $inicio,
            'fim' => $fim,
        ]);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array{ganhos:int,perdidos:int,percentual:float,tem_base:bool}
     */
    public function conversaoMes(int $contaId, string $inicio, string $fim): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN status = 'ganho' THEN 1 ELSE 0 END), 0) AS ganhos,
                COALESCE(SUM(CASE WHEN status = 'perdido' THEN 1 ELSE 0 END), 0) AS perdidos
             FROM negocios
             WHERE conta_id = :conta_id
               AND status IN (:status_ganho, :status_perdido)
               AND excluido_em IS NULL
               AND data_fechamento >= :inicio
               AND data_fechamento < :fim"
        );
        $this->bind($stmt, [
            'conta_id' => $contaId,
            'status_ganho' => Negocio::STATUS_GANHO,
            'status_perdido' => Negocio::STATUS_PERDIDO,
            'inicio' => $inicio,
            'fim' => $fim,
        ]);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $ganhos = (int) ($row['ganhos'] ?? 0);
        $perdidos = (int) ($row['perdidos'] ?? 0);
        $base = $ganhos + $perdidos;

        return [
            'ganhos' => $ganhos,
            'perdidos' => $perdidos,
            'percentual' => $base > 0 ? round(($ganhos / $base) * 100, 1) : 0.0,
            'tem_base' => $base > 0,
        ];
    }

    /**
     * @return array{ticket_medio_centavos:?int,tem_base:bool}
     */
    public function ticketMedio(int $contaId, string $inicio, string $fim): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(valor), 0) AS faturamento,
                    COUNT(*) AS ganhos
             FROM negocios
             WHERE conta_id = :conta_id
               AND status = :status
               AND excluido_em IS NULL
               AND data_fechamento >= :inicio
               AND data_fechamento < :fim"
        );
        $this->bind($stmt, [
            'conta_id' => $contaId,
            'status' => Negocio::STATUS_GANHO,
            'inicio' => $inicio,
            'fim' => $fim,
        ]);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $ganhos = (int) ($row['ganhos'] ?? 0);
        $faturamentoCentavos = Money::fromDecimal((string) ($row['faturamento'] ?? '0.00')) ?? 0;

        return [
            'ticket_medio_centavos' => $ganhos > 0
                ? (int) round($faturamentoCentavos / $ganhos)
                : null,
            'tem_base' => $ganhos > 0,
        ];
    }

    /**
     * Previsão ponderada (D-20) dos negócios abertos com previsão no mês.
     *
     * @return array{previsao_centavos:int,tem_base:bool}
     */
    public function previsaoMes(int $contaId, string $inicio, string $fim): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT ROUND(COALESCE(SUM(valor * CASE etapa
                WHEN 'prospeccao' THEN .10
                WHEN 'qualificacao' THEN .25
                WHEN 'envio_proposta' THEN .40
                WHEN 'reuniao_agendada' THEN .60
                WHEN 'negociacao' THEN .80
                WHEN 'fechamento' THEN .90
             END), 0), 2) AS previsao,
             COUNT(*) AS base
             FROM negocios
             WHERE conta_id = :conta_id
               AND status = :status
               AND excluido_em IS NULL
               AND previsao_fechamento >= :inicio
               AND previsao_fechamento < :fim"
        );
        $this->bind($stmt, [
            'conta_id' => $contaId,
            'status' => Negocio::STATUS_ABERTO,
            'inicio' => $inicio,
            'fim' => $fim,
        ]);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'previsao_centavos' => Money::fromDecimal((string) ($row['previsao'] ?? '0.00')) ?? 0,
            'tem_base' => (int) ($row['base'] ?? 0) > 0,
        ];
    }

    public function execucoesAtivas(int $contaId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM execucoes_servico
             WHERE conta_id = :conta_id
               AND status IN ('em_execucao', 'pausado')"
        );
        $this->bind($stmt, ['conta_id' => $contaId]);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function concluidosMes(int $contaId, string $inicio, string $fim): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM execucoes_servico
             WHERE conta_id = :conta_id
               AND status = :status
               AND concluido_em >= :inicio
               AND concluido_em < :fim'
        );
        $this->bind($stmt, [
            'conta_id' => $contaId,
            'status' => 'concluido',
            'inicio' => $inicio,
            'fim' => $fim,
        ]);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Faturamento dos negócios ganhos por semana do mês (4 faixas).
     *
     * @return array<int, int> valores em centavos, índices 0 a 3
     */
    public function faturamentoSemanal(int $contaId, string $inicio, string $fim): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT LEAST(FLOOR((DAY(data_fechamento) - 1) / 7), 3) AS semana,
                    COALESCE(SUM(valor), 0) AS total
             FROM negocios
             WHERE conta_id = :conta_id
               AND status = :status
               AND excluido_em IS NULL
               AND data_fechamento >= :inicio
               AND data_fechamento < :fim
             GROUP BY semana"
        );
        $this->bind($stmt, [
            'conta_id' => $contaId,
            'status' => Negocio::STATUS_GANHO,
            'inicio' => $inicio,
            'fim' => $fim,
        ]);
        $stmt->execute();

        $semanas = [0, 0, 0, 0];

        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            $indice = max(0, min(3, (int) ($row['semana'] ?? 0)));
            $semanas[$indice] = Money::fromDecimal((string) ($row['total'] ?? '0.00')) ?? 0;
        }

        return $semanas;
    }

    /**
     * Novos leads por semana do mês (4 faixas).
     *
     * @return array<int, int>
     */
    public function leadsSemanais(int $contaId, string $inicio, string $fim): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT LEAST(FLOOR((DAY(criado_em) - 1) / 7), 3) AS semana,
                    COUNT(*) AS total
             FROM negocios
             WHERE conta_id = :conta_id
               AND excluido_em IS NULL
               AND criado_em >= :inicio
               AND criado_em < :fim
             GROUP BY semana'
        );
        $this->bind($stmt, [
            'conta_id' => $contaId,
            'inicio' => $inicio,
            'fim' => $fim,
        ]);
        $stmt->execute();

        $semanas = [0, 0, 0, 0];

        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            $indice = max(0, min(3, (int) ($row['semana'] ?? 0)));
            $semanas[$indice] = (int) ($row['total'] ?? 0);
        }

        return $semanas;
    }

    /**
     * Negócios abertos agrupados por etapa.
     *
     * @return array<string, int>
     */
    public function etapasAbertas(int $contaId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT etapa, COUNT(*) AS total
             FROM negocios
             WHERE conta_id = :conta_id
               AND status = :status
               AND excluido_em IS NULL
             GROUP BY etapa'
        );
        $this->bind($stmt, [
            'conta_id' => $contaId,
            'status' => Negocio::STATUS_ABERTO,
        ]);
        $stmt->execute();

        $etapas = [];

        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            $etapas[(string) ($row['etapa'] ?? '')] = (int) ($row['total'] ?? 0);
        }

        return $etapas;
    }

    /**
     * Quantidade de serviços por status operacional.
     *
     * @return array{em_execucao:int,agendados:int,total:int}
     */
    public function servicosResumo(int $contaId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT status, COUNT(*) AS total
             FROM execucoes_servico
             WHERE conta_id = :conta_id
             GROUP BY status'
        );
        $this->bind($stmt, ['conta_id' => $contaId]);
        $stmt->execute();

        $emExecucao = 0;
        $agendados = 0;

        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            $status = (string) ($row['status'] ?? '');
            $total = (int) ($row['total'] ?? 0);

            if (in_array($status, ['em_execucao', 'pausado'], true)) {
                $emExecucao += $total;
            } elseif ($status === 'planejado') {
                $agendados += $total;
            }
        }

        return [
            'em_execucao' => $emExecucao,
            'agendados' => $agendados,
            'total' => $emExecucao + $agendados,
        ];
    }

    /**
     * Ciclo médio de venda (criação até fechamento) no período.
     */
    public function cicloMedioVenda(int $contaId, string $limite): ?int
    {
        $stmt = $this->pdo->prepare(
            'SELECT AVG(DATEDIFF(data_fechamento, criado_em)) AS media
             FROM negocios
             WHERE conta_id = :conta_id
               AND status = :status
               AND excluido_em IS NULL
               AND data_fechamento IS NOT NULL
               AND data_fechamento >= :limite'
        );
        $this->bind($stmt, [
            'conta_id' => $contaId,
            'status' => Negocio::STATUS_GANHO,
            'limite' => $limite,
        ]);
        $stmt->execute();
        $media = $stmt->fetchColumn();

        return $media === false || $media === null ? null : (int) round((float) $media);
    }

    /**
     * Ranking dos vendedores ativos por faturamento no período.
     *
     * @return array<int, array{nome:string,total_centavos:int}>
     */
    public function rankingVendedores(int $contaId, string $inicio, string $fim, int $limite = 3): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.nome, u.sobrenome,
                    COALESCE(SUM(CASE
                        WHEN n.status = 'ganho'
                         AND n.data_fechamento >= :inicio
                         AND n.data_fechamento < :fim
                         AND n.excluido_em IS NULL
                        THEN n.valor ELSE 0 END), 0) AS total
             FROM usuarios u
             LEFT JOIN negocios n
               ON n.responsavel_id = u.id
              AND n.conta_id = u.conta_id
             WHERE u.conta_id = :conta_id
               AND u.status = 'ativo'
               AND u.excluido_em IS NULL
             GROUP BY u.id, u.nome, u.sobrenome
             ORDER BY total DESC, u.nome ASC
             LIMIT " . max(1, min(10, $limite))
        );
        $this->bind($stmt, [
            'conta_id' => $contaId,
            'inicio' => $inicio,
            'fim' => $fim,
        ]);
        $stmt->execute();

        $ranking = [];

        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            $ranking[] = [
                'nome' => trim((string) ($row['nome'] ?? '') . ' ' . (string) ($row['sobrenome'] ?? '')),
                'total_centavos' => Money::fromDecimal((string) ($row['total'] ?? '0.00')) ?? 0,
            ];
        }

        return $ranking;
    }

    /**
     * Tempo médio (em minutos) entre a criação do negócio e a primeira
     * interação, agrupado por dia útil (segunda a sexta).
     *
     * @return array<int, ?int> índices 0 (segunda) a 4 (sexta)
     */
    public function tempoRespostaSemanal(int $contaId, string $inicio, string $fim): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT WEEKDAY(i.data_interacao) AS dia,
                    AVG(TIMESTAMPDIFF(MINUTE, n.criado_em, i.data_interacao)) AS minutos
             FROM interacoes i
             JOIN negocios n
               ON n.id = i.negocio_id
              AND n.conta_id = i.conta_id
             WHERE i.conta_id = :conta_id
               AND i.data_interacao >= :inicio
               AND i.data_interacao < :fim
             GROUP BY dia'
        );
        $this->bind($stmt, [
            'conta_id' => $contaId,
            'inicio' => $inicio,
            'fim' => $fim,
        ]);
        $stmt->execute();

        $dias = [null, null, null, null, null];

        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            $indice = (int) ($row['dia'] ?? -1);
            if ($indice >= 0 && $indice <= 4) {
                $dias[$indice] = max(0, (int) round((float) ($row['minutos'] ?? 0)));
            }
        }

        return $dias;
    }

    /**
     * Tarefas pendentes com prazo hoje + negócios abertos com previsão hoje.
     *
     * @return array<int, DashboardActivity>
     */
    public function atividadesDoDia(
        int $contaId,
        string $inicioDia,
        string $fimDia,
        ?DateTimeImmutable $agora = null
    ): array {
        $stmt = $this->pdo->prepare(
            "SELECT 'tarefa' AS tipo,
                    t.id AS id,
                    n.id AS negocio_id,
                    t.titulo AS titulo,
                    n.titulo AS negocio_titulo,
                    c.nome AS cliente_nome,
                    t.prazo AS data_hora,
                    NULL AS etapa
             FROM tarefas t
             JOIN negocios n
               ON n.id = t.negocio_id
              AND n.conta_id = t.conta_id
              AND n.excluido_em IS NULL
             LEFT JOIN clientes c
               ON c.id = n.cliente_id
              AND c.conta_id = n.conta_id
             WHERE t.conta_id = :conta_tarefa
               AND t.status = 'pendente'
               AND t.prazo >= :inicio_tarefa
               AND t.prazo < :fim_tarefa
             UNION ALL
             SELECT 'negocio' AS tipo,
                    n.id AS id,
                    n.id AS negocio_id,
                    n.titulo AS titulo,
                    n.titulo AS negocio_titulo,
                    c.nome AS cliente_nome,
                    CONCAT(n.previsao_fechamento, ' 12:00:00') AS data_hora,
                    n.etapa AS etapa
             FROM negocios n
             LEFT JOIN clientes c
               ON c.id = n.cliente_id
              AND c.conta_id = n.conta_id
             WHERE n.conta_id = :conta_negocio
               AND n.status = 'aberto'
               AND n.excluido_em IS NULL
               AND n.previsao_fechamento >= :inicio_negocio
               AND n.previsao_fechamento < :fim_negocio
             ORDER BY data_hora ASC, id ASC"
        );

        // `previsao_fechamento` é DATE. O intervalo do dia precisa ser
        // comparado como data pura; caso contrário, a previsão de amanhã
        // (DATE) seria considerada igual a amanhã 00:00:00.
        $inicioNegocio = substr($inicioDia, 0, 10);
        $fimNegocio = (new DateTimeImmutable($inicioDia))->modify('+1 day')->format('Y-m-d');

        $this->bind($stmt, [
            'conta_tarefa' => $contaId,
            'inicio_tarefa' => $inicioDia,
            'fim_tarefa' => $fimDia,
            'conta_negocio' => $contaId,
            'inicio_negocio' => $inicioNegocio,
            'fim_negocio' => $fimNegocio,
        ]);
        $stmt->execute();

        $agora = $agora ?? new DateTimeImmutable();
        $atividades = [];

        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (!is_array($row)) {
                continue;
            }

            $atividade = $this->activityFromRow($row, $agora);

            if ($atividade !== null) {
                $atividades[] = $atividade;
            }
        }

        return $atividades;
    }

    /**
     * Inteligência comercial: negócios parados, fechamentos próximos e os três
     * principais motivos de perda dos últimos 90 dias.
     *
     * @return array{parados:int,fechamentos_proximos:int,motivos:array<int, DashboardLossReason>}
     */
    public function inteligencia(
        int $contaId,
        string $hoje,
        string $limite15,
        string $limite90,
        string $limite7
    ): array {
        $stmt = $this->pdo->prepare(
            "SELECT
                (SELECT COUNT(*)
                 FROM negocios n
                 WHERE n.conta_id = :conta_parados
                   AND n.status = :status_parados
                   AND n.excluido_em IS NULL
                   AND n.criado_em < :limite_criacao
                   AND NOT EXISTS (
                       SELECT 1 FROM negocio_historico h
                       WHERE h.negocio_id = n.id
                         AND h.conta_id = n.conta_id
                         AND h.criado_em >= :limite_historico
                   )
                   AND NOT EXISTS (
                       SELECT 1 FROM interacoes i
                       WHERE i.negocio_id = n.id
                         AND i.conta_id = n.conta_id
                         AND i.criado_em >= :limite_interacao
                   )
                ) AS parados,
                (SELECT COUNT(*)
                 FROM negocios n
                 WHERE n.conta_id = :conta_proximos
                   AND n.status = :status_proximos
                   AND n.excluido_em IS NULL
                   AND n.previsao_fechamento BETWEEN :hoje AND :limite7
                ) AS fechamentos_proximos"
        );
        $this->bind($stmt, [
            'conta_parados' => $contaId,
            'status_parados' => Negocio::STATUS_ABERTO,
            'limite_criacao' => $limite15,
            'limite_historico' => $limite15,
            'limite_interacao' => $limite15,
            'conta_proximos' => $contaId,
            'status_proximos' => Negocio::STATUS_ABERTO,
            'hoje' => $hoje,
            'limite7' => $limite7,
        ]);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $motivos = [];

        $stmtMotivos = $this->pdo->prepare(
            'SELECT motivo_perda, COUNT(*) AS total
             FROM negocios
             WHERE conta_id = :conta_id
               AND status = :status
               AND excluido_em IS NULL
               AND motivo_perda IS NOT NULL
               AND TRIM(motivo_perda) <> \'\'
               AND data_fechamento >= :limite
             GROUP BY motivo_perda
             ORDER BY total DESC, motivo_perda ASC
             LIMIT 3'
        );
        $this->bind($stmtMotivos, [
            'conta_id' => $contaId,
            'status' => Negocio::STATUS_PERDIDO,
            'limite' => $limite90,
        ]);
        $stmtMotivos->execute();

        while (($motivo = $stmtMotivos->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (!is_array($motivo)) {
                continue;
            }

            $motivos[] = new DashboardLossReason(
                motivo: (string) ($motivo['motivo_perda'] ?? ''),
                total: (int) ($motivo['total'] ?? 0)
            );
        }

        return [
            'parados' => (int) ($row['parados'] ?? 0),
            'fechamentos_proximos' => (int) ($row['fechamentos_proximos'] ?? 0),
            'motivos' => $motivos,
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function activityFromRow(array $row, DateTimeImmutable $agora): ?DashboardActivity
    {
        $tipo = (string) ($row['tipo'] ?? '');
        $negocioId = (int) ($row['negocio_id'] ?? 0);
        $dataHora = $this->date($row['data_hora'] ?? null);

        if ($tipo === DashboardActivity::TIPO_TAREFA) {
            $titulo = trim((string) ($row['titulo'] ?? ''));
            $contexto = trim((string) ($row['negocio_titulo'] ?? ''));

            if ($titulo === '') {
                return null;
            }

            return new DashboardActivity(
                tipo: DashboardActivity::TIPO_TAREFA,
                id: (int) ($row['id'] ?? 0),
                negocioId: $negocioId,
                titulo: $titulo,
                contexto: $contexto,
                dataHora: $dataHora,
                horario: $dataHora?->format('H:i') ?? '—',
                atrasada: $dataHora !== null && $dataHora < $agora,
                url: '/funil?negocio=' . $negocioId . '&aba=tarefas',
            );
        }

        if ($tipo !== DashboardActivity::TIPO_NEGOCIO) {
            return null;
        }

        $titulo = trim((string) ($row['titulo'] ?? ''));

        if ($titulo === '') {
            return null;
        }

        $etapa = EtapaNegocio::tryFrom((string) ($row['etapa'] ?? ''));
        $contexto = array_values(array_filter([
            trim((string) ($row['cliente_nome'] ?? '')),
            $etapa?->label() ?? '',
        ], static fn (string $parte): bool => $parte !== ''));

        return new DashboardActivity(
            tipo: DashboardActivity::TIPO_NEGOCIO,
            id: (int) ($row['id'] ?? 0),
            negocioId: $negocioId,
            titulo: $titulo,
            contexto: implode(' · ', $contexto),
            dataHora: $dataHora,
            horario: 'Hoje',
            atrasada: false,
            url: '/funil?negocio=' . $negocioId,
        );
    }

    /**
     * @param array<string, mixed> $params
     */
    private function bind(\PDOStatement $stmt, array $params): void
    {
        foreach ($params as $nome => $valor) {
            $stmt->bindValue(
                ':' . $nome,
                $valor,
                is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
    }

    private function date(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }
}
