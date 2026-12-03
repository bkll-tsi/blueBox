<?php

declare(strict_types=1);

namespace App\DTO;

use App\Support\Money;

/**
 * Payload de relatórios por papel (TASK-21).
 *
 * O DTO é montado pelo servidor. Para colaborador, os campos financeiros
 * permanecem nulos e `toArray()` não cria nenhuma chave correspondente:
 * esconder apenas no HTML não basta.
 */
final readonly class ReportData
{
    /**
     * @param array<int, array{etapa:string,label:string,total:int}> $etapas
     * @param array<int, array{status:string,label:string,total:int}> $servicos
     * @param array<int, array{mes:string,label:string,criados:int,ganhos:int,perdidos:int}> $evolucao
     * @param array<int, array{ano:int,mes:int,label:string,faturamento_centavos:int}> $comparativo
     * @param array<int, array{usuario_id:int,nome:string,sobrenome:string,ganhos:int,perdidos:int,conversao:?float,ticket_centavos:?int,faturamento_centavos:int}> $ranking
     * @param array<int, array{motivo:string,total:int,percentual:float}> $motivos
     */
    public function __construct(
        public bool $admin,
        public string $periodoLabel,
        public string $inicio,
        public string $fim,
        public ?int $faturamentoCentavos,
        public int $ganhos,
        public int $perdidos,
        public ?int $ticketCentavos,
        public ?float $conversao,
        public ?int $previsaoCentavos,
        public ?float $cicloDias,
        public ?float $tempoRespostaHoras,
        public int $novosLeads,
        public array $etapas,
        public array $servicos,
        public array $evolucao,
        public array $comparativo,
        public array $ranking,
        public array $motivos,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            'admin' => $this->admin,
            'periodo' => [
                'label' => $this->periodoLabel,
                'inicio' => $this->inicio,
                'fim' => $this->fim,
            ],
            'kpis' => [
                'ganhos' => $this->ganhos,
                'novos_leads' => $this->novosLeads,
                'tempo_resposta' => $this->tempoRespostaHoras,
            ],
            'etapas' => $this->etapas,
            'servicos' => $this->servicos,
            'evolucao' => $this->evolucao,
        ];

        if (!$this->admin) {
            return $data;
        }

        $data['kpis']['faturamento'] = Money::decimal($this->faturamentoCentavos) ?? '0.00';
        $data['kpis']['ticket'] = Money::decimal($this->ticketCentavos);
        $data['kpis']['conversao'] = $this->conversao;
        $data['kpis']['previsao'] = Money::decimal($this->previsaoCentavos) ?? '0.00';
        $data['kpis']['ciclo'] = $this->cicloDias;

        $data['comparativo'] = array_map(
            static fn (array $item): array => [
                'ano' => $item['ano'],
                'mes' => $item['mes'],
                'label' => $item['label'],
                'faturamento' => Money::decimal($item['faturamento_centavos']) ?? '0.00',
            ],
            $this->comparativo
        );

        $data['ranking'] = array_map(
            static fn (array $item): array => [
                'usuario_id' => $item['usuario_id'],
                'nome' => $item['nome'],
                'sobrenome' => $item['sobrenome'],
                'ganhos' => $item['ganhos'],
                'perdidos' => $item['perdidos'],
                'conversao' => $item['conversao'],
                'ticket' => Money::decimal($item['ticket_centavos']),
                'faturamento' => Money::decimal($item['faturamento_centavos']) ?? '0.00',
            ],
            $this->ranking
        );

        $data['motivos'] = $this->motivos;

        return $data;
    }
}
