<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\DTO\ReportData;
use App\Models\Enums\EtapaNegocio;
use App\Models\Negocio;
use App\Support\Money;
use DateTimeImmutable;
use PDO;
use PDOStatement;

/**
 * Agregações dos relatórios (TASK-21).
 *
 * Toda consulta é escopada por `conta_id`. O colaborador sempre recebe
 * `responsavel_id = usuário` e nenhuma consulta de valor é executada para ele.
 * O repositório não abre transação: o ReportService é o dono do caso de uso.
 */
final class ReportRepository
{
    private const STATUS_SERVICO = [
        'planejado' => 'Planejado',
        'em_execucao' => 'Em execução',
        'pausado' => 'Pausado',
        'concluido' => 'Concluído',
        'cancelado' => 'Cancelado',
    ];

    private const MESES_CURTOS = [
        1 => 'jan', 2 => 'fev', 3 => 'mar', 4 => 'abr',
        5 => 'mai', 6 => 'jun', 7 => 'jul', 8 => 'ago',
        9 => 'set', 10 => 'out', 11 => 'nov', 12 => 'dez',
    ];

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * @param array{responsavel_id:?int,cliente_id:?int,origem:?string} $filtros
     * @param array{inicio_sql:string,fim_sql:string,inicio_iso:string,fim_iso:string,label:string,ano:int} $periodo
     */
    public function gerar(
        int $contaId,
        bool $admin,
        int $usuarioId,
        array $filtros,
        array $periodo,
        DateTimeImmutable $agora
    ): ReportData {
        $responsavel = $admin ? ($filtros['responsavel_id'] ?? null) : $usuarioId;
        $cliente = $filtros['cliente_id'] ?? null;
        $origem = $filtros['origem'] ?? null;

        $inicio = (string) $periodo['inicio_sql'];
        $fim = (string) $periodo['fim_sql'];
        $inicioData = substr($inicio, 0, 10);
        $fimData = substr($fim, 0, 10);

        $faturamentoCentavos = null;
        $ticketCentavos = null;
        $conversao = null;
        $previsaoCentavos = null;
        $cicloDias = null;
        $perdidos = 0;

        if ($admin) {
            $financeiro = $this->financeiroAdmin(
                $contaId,
                $responsavel,
                $cliente,
                $origem,
                $inicio,
                $fim
            );

            $ganhos = $financeiro['ganhos'];
            $perdidos = $financeiro['perdidos'];
            $faturamentoCentavos = $financeiro['faturamento_centavos'];
            $ticketCentavos = $financeiro['ticket_centavos'];
            $conversao = $financeiro['conversao'];
            $cicloDias = $financeiro['ciclo_dias'];
            $previsaoCentavos = $this->previsaoAdmin(
                $contaId,
                $responsavel,
                $cliente,
                $origem,
                $inicioData,
                $fimData
            );
        } else {
            $ganhos = $this->contarGanhos(
                $contaId,
                $responsavel,
                $cliente,
                $origem,
                $inicio,
                $fim
            );
        }

        return new ReportData(
            admin: $admin,
            periodoLabel: (string) $periodo['label'],
            inicio: (string) $periodo['inicio_iso'],
            fim: (string) $periodo['fim_iso'],
            faturamentoCentavos: $faturamentoCentavos,
            ganhos: $ganhos,
            perdidos: $perdidos,
            ticketCentavos: $ticketCentavos,
            conversao: $conversao,
            previsaoCentavos: $previsaoCentavos,
            cicloDias: $cicloDias,
            tempoRespostaHoras: $this->tempoResposta(
                $contaId,
                $responsavel,
                $cliente,
                $origem,
                $inicio,
                $fim
            ),
            novosLeads: $this->novosLeads(
                $contaId,
                $responsavel,
                $cliente,
                $origem,
                $inicio,
                $fim
            ),
            etapas: $this->etapasAbertas(
                $contaId,
                $responsavel,
                $cliente,
                $origem
            ),
            servicos: $this->servicosPorStatus(
                $contaId,
                $responsavel,
                $cliente
            ),
            evolucao: $this->evolucao(
                $contaId,
                $responsavel,
                $cliente,
                $origem,
                $agora
            ),
            comparativo: $admin
                ? $this->comparativo(
                    $contaId,
                    $responsavel,
                    $cliente,
                    $origem,
                    (int) $periodo['ano']
                )
                : [],
            ranking: $admin
                ? $this->ranking(
                    $contaId,
                    $responsavel,
                    $cliente,
                    $origem,
                    $inicio,
                    $fim
                )
                : [],
            motivos: $admin
                ? $this->motivosPerda(
                    $contaId,
                    $responsavel,
                    $cliente,
                    $origem,
                    $inicio,
                    $fim
                )
                : [],
        );
    }

    /**
     * @return array{ganhos:int,perdidos:int,faturamento_centavos:int,ticket_centavos:?int,conversao:?float,ciclo_dias:?float}
     */
    private function financeiroAdmin(
        int $contaId,
        ?int $responsavel,
        ?int $cliente,
        ?string $origem,
        string $inicio,
        string $fim
    ): array {
        [$where, $params] = $this->whereNegocio($contaId, $responsavel, $cliente, $origem);

        $params['status_ganho'] = Negocio::STATUS_GANHO;
        $params['status_perdido'] = Negocio::STATUS_PERDIDO;
        $params['status_ganho_valor'] = Negocio::STATUS_GANHO;
        $params['status_ganho_ciclo'] = Negocio::STATUS_GANHO;
        $params['status_ganho_in'] = Negocio::STATUS_GANHO;
        $params['status_perdido_in'] = Negocio::STATUS_PERDIDO;
        $params['inicio'] = $inicio;
        $params['fim'] = $fim;

        $sql = 'SELECT
                    COALESCE(SUM(n.status = :status_ganho), 0) AS ganhos,
                    COALESCE(SUM(n.status = :status_perdido), 0) AS perdidos,
                    COALESCE(SUM(CASE WHEN n.status = :status_ganho_valor THEN n.valor ELSE 0 END), 0) AS faturamento,
                    AVG(CASE WHEN n.status = :status_ganho_ciclo
                        THEN TIMESTAMPDIFF(HOUR, n.criado_em, n.data_fechamento) END) / 24 AS ciclo
                FROM negocios n
                WHERE ' . implode(' AND ', $where) . '
                  AND n.status IN (:status_ganho_in, :status_perdido_in)
                  AND n.data_fechamento >= :inicio
                  AND n.data_fechamento < :fim
                LIMIT 1';

        $row = $this->fetchOne($sql, $params);
        $ganhos = (int) ($row['ganhos'] ?? 0);
        $perdidos = (int) ($row['perdidos'] ?? 0);
        $faturamento = Money::fromDecimal((string) ($row['faturamento'] ?? '0.00')) ?? 0;
        $base = $ganhos + $perdidos;

        return [
            'ganhos' => $ganhos,
            'perdidos' => $perdidos,
            'faturamento_centavos' => $faturamento,
            'ticket_centavos' => $ganhos > 0 ? (int) round($faturamento / $ganhos) : null,
            'conversao' => $base > 0 ? round(($ganhos / $base) * 100, 1) : null,
            'ciclo_dias' => $row['ciclo'] !== null ? round((float) $row['ciclo'], 1) : null,
        ];
    }

    private function contarGanhos(
        int $contaId,
        ?int $responsavel,
        ?int $cliente,
        ?string $origem,
        string $inicio,
        string $fim
    ): int {
        [$where, $params] = $this->whereNegocio($contaId, $responsavel, $cliente, $origem);
        $params['status'] = Negocio::STATUS_GANHO;
        $params['inicio'] = $inicio;
        $params['fim'] = $fim;

        $sql = 'SELECT COUNT(*)
                FROM negocios n
                WHERE ' . implode(' AND ', $where) . '
                  AND n.status = :status
                  AND n.data_fechamento >= :inicio
                  AND n.data_fechamento < :fim';

        return (int) $this->fetchValue($sql, $params);
    }

    private function previsaoAdmin(
        int $contaId,
        ?int $responsavel,
        ?int $cliente,
        ?string $origem,
        string $inicioData,
        string $fimData
    ): int {
        [$where, $params] = $this->whereNegocio($contaId, $responsavel, $cliente, $origem);
        $params['status'] = Negocio::STATUS_ABERTO;
        $params['inicio'] = $inicioData;
        $params['fim'] = $fimData;

        $sql = "SELECT ROUND(COALESCE(SUM(n.valor * CASE n.etapa
                    WHEN 'prospeccao' THEN .10
                    WHEN 'qualificacao' THEN .25
                    WHEN 'envio_proposta' THEN .40
                    WHEN 'reuniao_agendada' THEN .60
                    WHEN 'negociacao' THEN .80
                    WHEN 'fechamento' THEN .90
                    ELSE 0
                END), 0), 2) AS previsao
                FROM negocios n
                WHERE " . implode(' AND ', $where) . '
                  AND n.status = :status
                  AND n.previsao_fechamento >= :inicio
                  AND n.previsao_fechamento < :fim';

        $valor = $this->fetchValue($sql, $params);

        return Money::fromDecimal((string) ($valor ?? '0.00')) ?? 0;
    }

    private function tempoResposta(
        int $contaId,
        ?int $responsavel,
        ?int $cliente,
        ?string $origem,
        string $inicio,
        string $fim
    ): ?float {
        [$where, $params] = $this->whereNegocio($contaId, $responsavel, $cliente, $origem);
        $where[] = 'h.primeiro_evento > n.criado_em';
        $params['conta_hist'] = $contaId;
        $params['inicio'] = $inicio;
        $params['fim'] = $fim;

        $sql = "SELECT AVG(TIMESTAMPDIFF(HOUR, n.criado_em, h.primeiro_evento)) AS horas
                FROM negocios n
                JOIN (
                    SELECT negocio_id, MIN(criado_em) AS primeiro_evento
                    FROM negocio_historico
                    WHERE conta_id = :conta_hist
                      AND tipo IN ('etapa', 'interacao')
                    GROUP BY negocio_id
                ) h ON h.negocio_id = n.id
                WHERE " . implode(' AND ', $where) . '
                  AND n.criado_em >= :inicio
                  AND n.criado_em < :fim';

        $valor = $this->fetchValue($sql, $params);

        return $valor === null ? null : round((float) $valor, 1);
    }

    private function novosLeads(
        int $contaId,
        ?int $responsavel,
        ?int $cliente,
        ?string $origem,
        string $inicio,
        string $fim
    ): int {
        [$where, $params] = $this->whereNegocio($contaId, $responsavel, $cliente, $origem);
        $params['inicio'] = $inicio;
        $params['fim'] = $fim;

        $sql = 'SELECT COUNT(*)
                FROM negocios n
                WHERE ' . implode(' AND ', $where) . '
                  AND n.criado_em >= :inicio
                  AND n.criado_em < :fim';

        return (int) $this->fetchValue($sql, $params);
    }

    /**
     * @return array<int, array{etapa:string,label:string,total:int}>
     */
    private function etapasAbertas(
        int $contaId,
        ?int $responsavel,
        ?int $cliente,
        ?string $origem
    ): array {
        [$where, $params] = $this->whereNegocio($contaId, $responsavel, $cliente, $origem);
        $params['status'] = Negocio::STATUS_ABERTO;

        $sql = 'SELECT n.etapa, COUNT(*) AS total
                FROM negocios n
                WHERE ' . implode(' AND ', $where) . '
                  AND n.status = :status
                GROUP BY n.etapa';

        $totais = [];

        foreach ($this->fetchAll($sql, $params) as $row) {
            $totais[(string) $row['etapa']] = (int) $row['total'];
        }

        $etapas = [];

        foreach (EtapaNegocio::cases() as $etapa) {
            $etapas[] = [
                'etapa' => $etapa->value,
                'label' => $etapa->label(),
                'total' => $totais[$etapa->value] ?? 0,
            ];
        }

        return $etapas;
    }

    /**
     * @return array<int, array{status:string,label:string,total:int}>
     */
    private function servicosPorStatus(
        int $contaId,
        ?int $responsavel,
        ?int $cliente
    ): array {
        $where = ['e.conta_id = :conta_id'];
        $params = ['conta_id' => $contaId];

        if ($responsavel !== null) {
            $where[] = 'e.responsavel_id = :responsavel_id';
            $params['responsavel_id'] = $responsavel;
        }

        if ($cliente !== null) {
            $where[] = 'e.cliente_id = :cliente_id';
            $params['cliente_id'] = $cliente;
        }

        $sql = 'SELECT e.status, COUNT(*) AS total
                FROM execucoes_servico e
                WHERE ' . implode(' AND ', $where) . '
                GROUP BY e.status';

        $totais = [];

        foreach ($this->fetchAll($sql, $params) as $row) {
            $totais[(string) $row['status']] = (int) $row['total'];
        }

        $servicos = [];

        foreach (self::STATUS_SERVICO as $status => $label) {
            $servicos[] = [
                'status' => $status,
                'label' => $label,
                'total' => $totais[$status] ?? 0,
            ];
        }

        return $servicos;
    }

    /**
     * @return array<int, array{mes:string,label:string,criados:int,ganhos:int,perdidos:int}>
     */
    private function evolucao(
        int $contaId,
        ?int $responsavel,
        ?int $cliente,
        ?string $origem,
        DateTimeImmutable $agora
    ): array {
        $inicio = $agora->modify('first day of this month')->setTime(0, 0, 0)->modify('-11 months');
        $fim = $agora->modify('first day of next month')->setTime(0, 0, 0);
        $inicioSql = $inicio->format('Y-m-d H:i:s');
        $fimSql = $fim->format('Y-m-d H:i:s');

        [$where, $params] = $this->whereNegocio($contaId, $responsavel, $cliente, $origem);
        $params['inicio'] = $inicioSql;
        $params['fim'] = $fimSql;

        $sqlCriados = 'SELECT DATE_FORMAT(n.criado_em, \'%Y-%m\') AS mes, COUNT(*) AS total
                       FROM negocios n
                       WHERE ' . implode(' AND ', $where) . '
                         AND n.criado_em >= :inicio
                         AND n.criado_em < :fim
                       GROUP BY mes';

        $criados = [];

        foreach ($this->fetchAll($sqlCriados, $params) as $row) {
            $criados[(string) $row['mes']] = (int) $row['total'];
        }

        $paramsFechados = $params;
        $paramsFechados['status_ganho'] = Negocio::STATUS_GANHO;
        $paramsFechados['status_perdido'] = Negocio::STATUS_PERDIDO;
        $paramsFechados['status_ganho_in'] = Negocio::STATUS_GANHO;
        $paramsFechados['status_perdido_in'] = Negocio::STATUS_PERDIDO;

        $sqlFechados = 'SELECT DATE_FORMAT(n.data_fechamento, \'%Y-%m\') AS mes,
                               COALESCE(SUM(n.status = :status_ganho), 0) AS ganhos,
                               COALESCE(SUM(n.status = :status_perdido), 0) AS perdidos
                        FROM negocios n
                        WHERE ' . implode(' AND ', $where) . '
                          AND n.status IN (:status_ganho_in, :status_perdido_in)
                          AND n.data_fechamento >= :inicio
                          AND n.data_fechamento < :fim
                        GROUP BY mes';

        $fechados = [];

        foreach ($this->fetchAll($sqlFechados, $paramsFechados) as $row) {
            $fechados[(string) $row['mes']] = [
                'ganhos' => (int) $row['ganhos'],
                'perdidos' => (int) $row['perdidos'],
            ];
        }

        $evolucao = [];
        $cursor = $inicio;

        for ($i = 0; $i < 12; $i++) {
            $chave = $cursor->format('Y-m');
            $mes = (int) $cursor->format('n');
            $evolucao[] = [
                'mes' => $chave,
                'label' => self::MESES_CURTOS[$mes] . '/' . $cursor->format('y'),
                'criados' => $criados[$chave] ?? 0,
                'ganhos' => $fechados[$chave]['ganhos'] ?? 0,
                'perdidos' => $fechados[$chave]['perdidos'] ?? 0,
            ];
            $cursor = $cursor->modify('+1 month');
        }

        return $evolucao;
    }

    /**
     * @return array<int, array{ano:int,mes:int,label:string,faturamento_centavos:int}>
     */
    private function comparativo(
        int $contaId,
        ?int $responsavel,
        ?int $cliente,
        ?string $origem,
        int $ano
    ): array {
        $inicio = sprintf('%04d-01-01 00:00:00', $ano);
        $fim = sprintf('%04d-01-01 00:00:00', $ano + 1);

        [$where, $params] = $this->whereNegocio($contaId, $responsavel, $cliente, $origem);
        $params['status'] = Negocio::STATUS_GANHO;
        $params['inicio'] = $inicio;
        $params['fim'] = $fim;

        $sql = 'SELECT MONTH(n.data_fechamento) AS mes,
                       COALESCE(SUM(n.valor), 0) AS faturamento
                FROM negocios n
                WHERE ' . implode(' AND ', $where) . '
                  AND n.status = :status
                  AND n.data_fechamento >= :inicio
                  AND n.data_fechamento < :fim
                GROUP BY mes';

        $valores = [];

        foreach ($this->fetchAll($sql, $params) as $row) {
            $valores[(int) $row['mes']] =
                Money::fromDecimal((string) $row['faturamento']) ?? 0;
        }

        $comparativo = [];

        for ($mes = 1; $mes <= 12; $mes++) {
            $comparativo[] = [
                'ano' => $ano,
                'mes' => $mes,
                'label' => self::MESES_CURTOS[$mes],
                'faturamento_centavos' => $valores[$mes] ?? 0,
            ];
        }

        return $comparativo;
    }

    /**
     * @return array<int, array{usuario_id:int,nome:string,sobrenome:string,ganhos:int,perdidos:int,conversao:?float,ticket_centavos:?int,faturamento_centavos:int}>
     */
    private function ranking(
        int $contaId,
        ?int $responsavel,
        ?int $cliente,
        ?string $origem,
        string $inicio,
        string $fim
    ): array {
        [$where, $params] = $this->whereNegocio($contaId, $responsavel, $cliente, $origem);
        $params['status_ganho'] = Negocio::STATUS_GANHO;
        $params['status_perdido'] = Negocio::STATUS_PERDIDO;
        $params['status_ganho_valor'] = Negocio::STATUS_GANHO;
        $params['status_ganho_in'] = Negocio::STATUS_GANHO;
        $params['status_perdido_in'] = Negocio::STATUS_PERDIDO;
        $params['inicio'] = $inicio;
        $params['fim'] = $fim;

        $sql = 'SELECT u.id AS usuario_id,
                       u.nome,
                       u.sobrenome,
                       COALESCE(SUM(n.status = :status_ganho), 0) AS ganhos,
                       COALESCE(SUM(n.status = :status_perdido), 0) AS perdidos,
                       COALESCE(SUM(CASE WHEN n.status = :status_ganho_valor THEN n.valor ELSE 0 END), 0) AS faturamento
                FROM negocios n
                JOIN usuarios u
                  ON u.id = n.responsavel_id
                 AND u.conta_id = n.conta_id
                WHERE ' . implode(' AND ', $where) . '
                  AND n.status IN (:status_ganho_in, :status_perdido_in)
                  AND n.data_fechamento >= :inicio
                  AND n.data_fechamento < :fim
                GROUP BY u.id, u.nome, u.sobrenome
                HAVING ganhos > 0
                ORDER BY faturamento DESC, ganhos DESC, u.nome ASC, u.sobrenome ASC
                LIMIT 10';

        $ranking = [];

        foreach ($this->fetchAll($sql, $params) as $row) {
            $ganhos = (int) $row['ganhos'];
            $perdidos = (int) $row['perdidos'];
            $faturamento = Money::fromDecimal((string) $row['faturamento']) ?? 0;
            $base = $ganhos + $perdidos;

            $ranking[] = [
                'usuario_id' => (int) $row['usuario_id'],
                'nome' => (string) $row['nome'],
                'sobrenome' => (string) $row['sobrenome'],
                'ganhos' => $ganhos,
                'perdidos' => $perdidos,
                'conversao' => $base > 0 ? round(($ganhos / $base) * 100, 1) : null,
                'ticket_centavos' => $ganhos > 0 ? (int) round($faturamento / $ganhos) : null,
                'faturamento_centavos' => $faturamento,
            ];
        }

        return $ranking;
    }

    /**
     * @return array<int, array{motivo:string,total:int,percentual:float}>
     */
    private function motivosPerda(
        int $contaId,
        ?int $responsavel,
        ?int $cliente,
        ?string $origem,
        string $inicio,
        string $fim
    ): array {
        [$where, $params] = $this->whereNegocio($contaId, $responsavel, $cliente, $origem);
        $params['status'] = Negocio::STATUS_PERDIDO;
        $params['inicio'] = $inicio;
        $params['fim'] = $fim;

        $sql = "SELECT COALESCE(NULLIF(TRIM(n.motivo_perda), ''), 'Não informado') AS motivo,
                       COUNT(*) AS total
                FROM negocios n
                WHERE " . implode(' AND ', $where) . '
                  AND n.status = :status
                  AND n.data_fechamento >= :inicio
                  AND n.data_fechamento < :fim
                GROUP BY motivo
                ORDER BY total DESC, motivo ASC';

        $rows = $this->fetchAll($sql, $params);
        $totalGeral = 0;

        foreach ($rows as $row) {
            $totalGeral += (int) $row['total'];
        }

        $motivos = [];

        foreach ($rows as $row) {
            $total = (int) $row['total'];
            $motivos[] = [
                'motivo' => (string) $row['motivo'],
                'total' => $total,
                'percentual' => $totalGeral > 0 ? round(($total / $totalGeral) * 100, 1) : 0.0,
            ];
        }

        return $motivos;
    }

    /**
     * @return array{0:array<int,string>,1:array<string,int|string>}
     */
    private function whereNegocio(
        int $contaId,
        ?int $responsavel,
        ?int $cliente,
        ?string $origem
    ): array {
        $where = ['n.conta_id = :conta_id', 'n.excluido_em IS NULL'];
        $params = ['conta_id' => $contaId];

        if ($responsavel !== null) {
            $where[] = 'n.responsavel_id = :responsavel_id';
            $params['responsavel_id'] = $responsavel;
        }

        if ($cliente !== null) {
            $where[] = 'n.cliente_id = :cliente_id';
            $params['cliente_id'] = $cliente;
        }

        if ($origem !== null) {
            $where[] = 'n.origem = :origem';
            $params['origem'] = $origem;
        }

        return [$where, $params];
    }

    /**
     * @param array<string, int|string> $params
     * @return array<string, mixed>
     */
    private function fetchOne(string $sql, array $params): array
    {
        $stmt = $this->prepare($sql, $params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : [];
    }

    /**
     * @param array<string, int|string> $params
     * @return array<int, array<string, mixed>>
     */
    private function fetchAll(string $sql, array $params): array
    {
        $stmt = $this->prepare($sql, $params);
        $rows = [];

        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * @param array<string, int|string> $params
     */
    private function fetchValue(string $sql, array $params): mixed
    {
        $stmt = $this->prepare($sql, $params);
        $value = $stmt->fetchColumn();

        return $value === false ? null : $value;
    }

    /**
     * @param array<string, int|string> $params
     */
    private function prepare(string $sql, array $params): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $nome => $valor) {
            $stmt->bindValue(
                ':' . $nome,
                $valor,
                is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }

        $stmt->execute();

        return $stmt;
    }
}
