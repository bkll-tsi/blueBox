<?php

declare(strict_types=1);

namespace App\DTO;

use App\Models\Negocio;
use App\Support\Money;
use DateTimeImmutable;

/**
 * Leitura operacional de um negócio para o quadro e para JSON.
 *
 * O DTO carrega apenas dados operacionais. As chaves financeiras existem
 * exclusivamente quando o ator é administrador e o chamador pede a inclusão
 * explícita no `toArray()`. Para colaborador, `podeVerValor` é falso e o valor
 * permanece nulo mesmo que o chamador passe `true`.
 */
final readonly class NegocioOperacional
{
    public function __construct(
        public int $id,
        public int $contaId,
        public string $titulo,
        public int $clienteId,
        public string $clienteNome,
        public ?string $clienteCidade,
        public ?string $clienteUf,
        public int $responsavelId,
        public string $responsavelNome,
        public string $responsavelSobrenome,
        public string $responsavelIniciais,
        public ?int $servicoId,
        public ?string $servicoNome,
        public string $etapa,
        public string $etapaLabel,
        public string $origem,
        public string $origemLabel,
        public ?string $previsaoFechamento,
        public bool $atrasado,
        public bool $quente,
        public string $status,
        public ?string $condicaoPagamento,
        public ?string $concorrente,
        public int $diasEtapa,
        public ?string $proximaTarefa,
        public ?DateTimeImmutable $criadoEm,
        public bool $podeVerValor,
        public ?int $valorCentavos,
    ) {}

    public static function fromNegocio(Negocio $negocio, bool $admin): self
    {
        $hoje = new DateTimeImmutable('today');
        $previsao = $negocio->previsaoFechamento;
        $atrasado = $previsao !== null && $previsao < $hoje;
        $quente = !$atrasado
            && $previsao !== null
            && $previsao <= $hoje->modify('+7 days');

        $nome = trim($negocio->responsavelNome . ' ' . $negocio->responsavelSobrenome);
        $partes = preg_split('/\s+/u', $nome) ?: [];
        $primeira = isset($partes[0]) ? mb_substr($partes[0], 0, 1, 'UTF-8') : '';
        $segunda = isset($partes[1]) ? mb_substr($partes[1], 0, 1, 'UTF-8') : '';

        return new self(
            id: $negocio->id,
            contaId: $negocio->contaId,
            titulo: $negocio->titulo,
            clienteId: $negocio->clienteId,
            clienteNome: (string) ($negocio->clienteNome ?? ''),
            clienteCidade: $negocio->clienteCidade,
            clienteUf: $negocio->clienteUf,
            responsavelId: $negocio->responsavelId,
            responsavelNome: (string) ($negocio->responsavelNome ?? ''),
            responsavelSobrenome: (string) ($negocio->responsavelSobrenome ?? ''),
            responsavelIniciais: mb_strtoupper($primeira . $segunda, 'UTF-8'),
            servicoId: $negocio->servicoId,
            servicoNome: $negocio->servicoNome,
            etapa: $negocio->etapa->value,
            etapaLabel: $negocio->etapa->label(),
            origem: $negocio->origem->value,
            origemLabel: $negocio->origem->label(),
            previsaoFechamento: $previsao?->format('Y-m-d'),
            atrasado: $atrasado,
            quente: $quente,
            status: $negocio->status,
            condicaoPagamento: $negocio->condicaoPagamento,
            concorrente: $negocio->concorrente,
            diasEtapa: $negocio->diasEtapa,
            proximaTarefa: $negocio->proximaTarefa?->format('Y-m-d'),
            criadoEm: $negocio->criadoEm,
            podeVerValor: $admin,
            valorCentavos: $admin ? $negocio->valorCentavos : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(bool $incluirValor = false): array
    {
        $data = [
            'id' => $this->id,
            'conta_id' => $this->contaId,
            'titulo' => $this->titulo,
            'cliente_id' => $this->clienteId,
            'cliente_nome' => $this->clienteNome,
            'cliente_cidade' => $this->clienteCidade,
            'cliente_uf' => $this->clienteUf,
            'responsavel_id' => $this->responsavelId,
            'responsavel_nome' => $this->responsavelNome,
            'responsavel_sobrenome' => $this->responsavelSobrenome,
            'responsavel_iniciais' => $this->responsavelIniciais,
            'servico_id' => $this->servicoId,
            'servico_nome' => $this->servicoNome,
            'etapa' => $this->etapa,
            'etapa_label' => $this->etapaLabel,
            'origem' => $this->origem,
            'origem_label' => $this->origemLabel,
            'previsao_fechamento' => $this->previsaoFechamento,
            'atrasado' => $this->atrasado,
            'quente' => $this->quente,
            'status' => $this->status,
            'condicao_pagamento' => $this->condicaoPagamento,
            'concorrente' => $this->concorrente,
            'dias_etapa' => $this->diasEtapa,
            'proxima_tarefa' => $this->proximaTarefa,
            'criado_em' => $this->criadoEm?->format('Y-m-d H:i:s'),
        ];

        if ($incluirValor && $this->podeVerValor) {
            $data['valor'] = Money::decimal($this->valorCentavos);
            $data['valor_centavos'] = $this->valorCentavos;
            $data['valor_input'] = Money::input($this->valorCentavos);
        }

        return $data;
    }
}
