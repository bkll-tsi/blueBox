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

        return $data;
    }
}
