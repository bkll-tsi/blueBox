<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\DashboardData;
use App\Models\Enums\EtapaNegocio;
use App\Models\Usuario;
use App\Repositories\DashboardRepository;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Monta o payload do painel por papel (TASK-20).
 *
 * A decisão de visibilidade fica no servidor: para colaborador, os métodos
 * financeiros do repositório não são chamados e o DTO permanece sem valores.
 */
final class DashboardService
{
    private const MESES = [
        1 => 'janeiro',
        2 => 'fevereiro',
        3 => 'março',
        4 => 'abril',
        5 => 'maio',
        6 => 'junho',
        7 => 'julho',
        8 => 'agosto',
        9 => 'setembro',
        10 => 'outubro',
        11 => 'novembro',
        12 => 'dezembro',
    ];

    /**
     * Meta mensal usada pelo bloco "KPIs do mês".
     *
     * Enquanto não existe configuração de meta por conta no schema, o valor
     * fica centralizado em `app.dashboard_meta_centavos`.
     */
    private function metaMensalCentavos(): int
    {
        return max(0, (int) config('app.dashboard_meta_centavos', 41_600_000));
    }

    private DashboardRepository $repository;

    public function __construct(?DashboardRepository $repository = null)
    {
        $this->repository = $repository ?? new DashboardRepository();
    }

    public function montar(Usuario $usuario, ?DateTimeImmutable $agora = null): DashboardData
    {
        $fuso = new DateTimeZone('America/Sao_Paulo');
        $agora = ($agora ?? new DateTimeImmutable('now', $fuso))->setTimezone($fuso);

        $contaId = $usuario->contaId;
        $admin = $usuario->isAdmin();

        $inicio = $agora->modify('first day of this month')->setTime(0, 0, 0);
        $fim = $inicio->modify('+1 month');

        $inicioSql = $inicio->format('Y-m-d H:i:s');
        $fimSql = $fim->format('Y-m-d H:i:s');
        $inicioDia = $agora->setTime(0, 0, 0)->format('Y-m-d H:i:s');
        $fimDia = $agora->setTime(0, 0, 0)->modify('+1 day')->format('Y-m-d H:i:s');
        $hoje = $agora->format('Y-m-d');
        $limite15 = $agora->modify('-15 days')->format('Y-m-d H:i:s');
        $limite90 = $agora->modify('-90 days')->format('Y-m-d H:i:s');
        $limite7 = $agora->modify('+7 days')->format('Y-m-d');

        $faturamentoCentavos = null;
        $conversao = null;
        $ticketMedioCentavos = null;
        $previsaoCentavos = null;

        if ($admin) {
            $faturamento = $this->repository->faturamentoMes($contaId, $inicioSql, $fimSql);
            $ganhosMes = $faturamento['ganhos'];
            $faturamentoCentavos = $ganhosMes > 0 ? $faturamento['faturamento_centavos'] : null;

            $conversaoDados = $this->repository->conversaoMes($contaId, $inicioSql, $fimSql);
            $conversao = $conversaoDados['tem_base'] ? $conversaoDados['percentual'] : null;

            $ticket = $this->repository->ticketMedio($contaId, $inicioSql, $fimSql);
            $ticketMedioCentavos = $ticket['ticket_medio_centavos'];

            $previsao = $this->repository->previsaoMes($contaId, $inicioSql, $fimSql);
            $previsaoCentavos = $previsao['tem_base'] ? $previsao['previsao_centavos'] : null;
        } else {
            $ganhosMes = $this->repository->ganhosMes($contaId, $inicioSql, $fimSql);
        }

        $inteligencia = $this->repository->inteligencia(
            $contaId,
            $hoje,
            $limite15,
            $limite90,
            $limite7
        );

        $faturamentoSemanal = [];
        $rankingVendedores = [];
        $metaCentavos = null;

        if ($admin) {
            $metaCentavos = $this->metaMensalCentavos();
            $rankingVendedores = $this->repository->rankingVendedores($contaId, $inicioSql, $fimSql);

            foreach ($this->repository->faturamentoSemanal($contaId, $inicioSql, $fimSql) as $indice => $valor) {
                $faturamentoSemanal[] = [
                    'label' => 'S' . ($indice + 1),
                    'valor_centavos' => $valor,
                ];
            }
        }

        $leadsSemanais = [];
        foreach ($this->repository->leadsSemanais($contaId, $inicioSql, $fimSql) as $indice => $total) {
            $leadsSemanais[] = [
                'label' => 'S' . ($indice + 1),
                'total' => $total,
            ];
        }

        $etapasAbertas = [];
        $contagemEtapas = $this->repository->etapasAbertas($contaId);
        $maiorGargalo = null;
        $maiorTotal = 0;

        foreach (EtapaNegocio::cases() as $etapa) {
            $total = (int) ($contagemEtapas[$etapa->value] ?? 0);
            $etapasAbertas[] = [
                'label' => $etapa->label(),
                'total' => $total,
            ];

            if ($total > $maiorTotal) {
                $maiorTotal = $total;
                $maiorGargalo = $etapa->label();
            }
        }

        $servicos = $this->repository->servicosResumo($contaId);
        $tempoResposta = [];
        $rotulosDias = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex'];

        foreach ($this->repository->tempoRespostaSemanal($contaId, $inicioSql, $fimSql) as $indice => $minutos) {
            $tempoResposta[] = [
                'label' => $rotulosDias[$indice],
                'minutos' => $minutos,
            ];
        }

        return new DashboardData(
            admin: $admin,
            periodoLabel: self::MESES[(int) $agora->format('n')] . ' de ' . $agora->format('Y'),
            faturamentoCentavos: $faturamentoCentavos,
            ganhosMes: $ganhosMes,
            novosLeadsMes: $this->repository->novosLeadsMes($contaId, $inicioSql, $fimSql),
            conversao: $conversao,
            ticketMedioCentavos: $ticketMedioCentavos,
            previsaoCentavos: $previsaoCentavos,
            execucoesAtivas: $this->repository->execucoesAtivas($contaId),
            concluidosMes: $this->repository->concluidosMes($contaId, $inicioSql, $fimSql),
            parados: $inteligencia['parados'],
            fechamentosProximos: $inteligencia['fechamentos_proximos'],
            motivosPerda: $inteligencia['motivos'],
            atividades: $this->repository->atividadesDoDia($contaId, $inicioDia, $fimDia, $agora),
            faturamentoSemanal: $faturamentoSemanal,
            leadsSemanais: $leadsSemanais,
            etapasAbertas: $etapasAbertas,
            metaCentavos: $metaCentavos,
            cicloMedioDias: $this->repository->cicloMedioVenda($contaId, $limite90),
            maiorGargalo: $maiorGargalo,
            rankingVendedores: $rankingVendedores,
            servicosEmExecucao: $servicos['em_execucao'],
            servicosAgendados: $servicos['agendados'],
            servicosTotal: $servicos['total'],
            tempoResposta: $tempoResposta,
        );
    }
}
