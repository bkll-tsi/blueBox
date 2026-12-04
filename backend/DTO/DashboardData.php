<?php

declare(strict_types=1);

namespace App\DTO;

use App\Support\Money;

/**
 * Payload do painel de gestão (TASK-20).
 *
 * O DTO é montado por papel. Para colaborador, todos os campos financeiros
 * permanecem nulos e `toArray()` nem sequer cria as chaves correspondentes —
 * ocultar no HTML não é suficiente; o valor não pode sair do servidor.
 */
final readonly class DashboardData
{
    /**
     * @param array<int, DashboardActivity> $atividades
     * @param array<int, DashboardLossReason> $motivosPerda
     * @param array<int, array{label:string,valor_centavos:int}> $faturamentoSemanal
     * @param array<int, array{label:string,total:int}> $leadsSemanais
     * @param array<int, array{label:string,total:int}> $etapasAbertas
     * @param array<int, array{nome:string,total_centavos:int}> $rankingVendedores
     * @param array<int, array{label:string,minutos:?int}> $tempoResposta
     */
    public function __construct(
        public bool $admin,
        public string $periodoLabel,
        public ?int $faturamentoCentavos,
        public int $ganhosMes,
        public int $novosLeadsMes,
        public ?float $conversao,
        public ?int $ticketMedioCentavos,
        public ?int $previsaoCentavos,
        public int $execucoesAtivas,
        public int $concluidosMes,
        public int $parados,
        public int $fechamentosProximos,
        public array $motivosPerda,
        public array $atividades,
        public array $faturamentoSemanal = [],
        public array $leadsSemanais = [],
        public array $etapasAbertas = [],
        public ?int $metaCentavos = null,
        public ?int $cicloMedioDias = null,
        public ?string $maiorGargalo = null,
        public array $rankingVendedores = [],
        public int $servicosEmExecucao = 0,
        public int $servicosAgendados = 0,
        public int $servicosTotal = 0,
        public array $tempoResposta = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            'periodo_label' => $this->periodoLabel,
            'ganhos_mes' => $this->ganhosMes,
            'novos_leads_mes' => $this->novosLeadsMes,
            'execucoes_ativas' => $this->execucoesAtivas,
            'concluidos_mes' => $this->concluidosMes,
            'parados' => $this->parados,
            'fechamentos_proximos' => $this->fechamentosProximos,
            'motivos_perda' => array_map(
                static fn (DashboardLossReason $motivo): array => $motivo->toArray(),
                $this->motivosPerda
            ),
            'atividades' => array_map(
                static fn (DashboardActivity $atividade): array => $atividade->toArray(),
                $this->atividades
            ),
            'leads_semanais' => $this->leadsSemanais,
            'etapas_abertas' => $this->etapasAbertas,
            'ciclo_medio_dias' => $this->cicloMedioDias,
            'maior_gargalo' => $this->maiorGargalo,
            'servicos_em_execucao' => $this->servicosEmExecucao,
            'servicos_agendados' => $this->servicosAgendados,
            'servicos_total' => $this->servicosTotal,
            'tempo_resposta' => $this->tempoResposta,
        ];

        if (!$this->admin) {
            return $data;
        }

        $data['faturamento_centavos'] = $this->faturamentoCentavos;
        $data['faturamento'] = Money::decimal($this->faturamentoCentavos);
        $data['conversao'] = $this->conversao;
        $data['ticket_medio_centavos'] = $this->ticketMedioCentavos;
        $data['ticket_medio'] = Money::decimal($this->ticketMedioCentavos);
        $data['previsao_centavos'] = $this->previsaoCentavos;
        $data['previsao'] = Money::decimal($this->previsaoCentavos);
        $data['faturamento_semanal'] = $this->faturamentoSemanal;
        $data['meta_centavos'] = $this->metaCentavos;
        $data['meta'] = Money::decimal($this->metaCentavos);
        $data['ranking_vendedores'] = $this->rankingVendedores;

        return $data;
    }
}
