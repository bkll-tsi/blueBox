<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Enums\EtapaNegocio;
use App\Models\Enums\OrigemNegocio;
use App\Support\Money;
use DateTimeImmutable;

/**
 * Negócio do funil de vendas.
 *
 * O agregado é sempre escopado pela conta proprietária. Os campos de contexto
 * (cliente, responsável, serviço, dias na etapa e próxima tarefa) só chegam
 * preenchidos quando a consulta faz os joins; nas demais leituras ficam nulos.
 *
 * O valor é armazenado em centavos e só é materializado quando a projeção
 * inclui a coluna financeira. A serialização também exige a permissão
 * explícita para incluir valor.
 */
final readonly class Negocio
{
    public const STATUS_ABERTO = 'aberto';
    public const STATUS_GANHO = 'ganho';
    public const STATUS_PERDIDO = 'perdido';

    public function __construct(
        public int $id,
        public int $contaId,
        public string $titulo,
        public int $clienteId,
        public int $responsavelId,
        public ?int $servicoId,
        public ?int $valorCentavos,
        public EtapaNegocio $etapa,
        public OrigemNegocio $origem,
        public ?DateTimeImmutable $previsaoFechamento,
        public string $status,
        public ?string $condicaoPagamento,
        public ?string $concorrente,
        public int $criadoPor,
        public ?DateTimeImmutable $criadoEm,
        public ?DateTimeImmutable $atualizadoEm,
        public ?DateTimeImmutable $excluidoEm,
        public ?string $motivoPerda = null,
        public ?string $clienteNome = null,
        public ?string $clienteCidade = null,
        public ?string $clienteUf = null,
        public ?string $responsavelNome = null,
        public ?string $responsavelSobrenome = null,
        public ?string $servicoNome = null,
        public int $diasEtapa = 0,
        public ?DateTimeImmutable $proximaTarefa = null,
        public ?DateTimeImmutable $dataFechamento = null,
        public ?int $fechadoPor = null,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $etapa = EtapaNegocio::tryFrom((string) ($row['etapa'] ?? '')) ?? EtapaNegocio::Prospeccao;
        $origem = OrigemNegocio::tryFrom((string) ($row['origem'] ?? '')) ?? OrigemNegocio::Outro;

        return new self(
            id: (int) ($row['id'] ?? 0),
            contaId: (int) ($row['conta_id'] ?? 0),
            titulo: (string) ($row['titulo'] ?? ''),
            clienteId: (int) ($row['cliente_id'] ?? 0),
            responsavelId: (int) ($row['responsavel_id'] ?? 0),
            servicoId: isset($row['servico_id']) && $row['servico_id'] !== null
                ? (int) $row['servico_id']
                : null,
            valorCentavos: self::valorFromRow($row),
            etapa: $etapa,
            origem: $origem,
            previsaoFechamento: self::date($row['previsao_fechamento'] ?? null),
            status: (string) ($row['status'] ?? self::STATUS_ABERTO),
            condicaoPagamento: self::text($row['condicao_pagamento'] ?? null),
            concorrente: self::text($row['concorrente'] ?? null),
            criadoPor: (int) ($row['criado_por'] ?? 0),
            criadoEm: self::date($row['criado_em'] ?? null),
            atualizadoEm: self::date($row['atualizado_em'] ?? null),
            excluidoEm: self::date($row['excluido_em'] ?? null),
            motivoPerda: self::text($row['motivo_perda'] ?? null),
            clienteNome: self::text($row['cliente_nome'] ?? null),
            clienteCidade: self::text($row['cidade'] ?? null),
            clienteUf: self::text($row['uf'] ?? null),
            responsavelNome: self::text($row['responsavel_nome'] ?? null),
            responsavelSobrenome: self::text($row['responsavel_sobrenome'] ?? null),
            servicoNome: self::text($row['servico_nome'] ?? null),
            diasEtapa: max(0, (int) ($row['dias_etapa'] ?? 0)),
            proximaTarefa: self::date($row['proxima_tarefa'] ?? null),
            dataFechamento: self::date($row['data_fechamento'] ?? null),
            fechadoPor: isset($row['fechado_por']) && $row['fechado_por'] !== null
                ? (int) $row['fechado_por']
                : null,
        );
    }

    public function estaAberto(): bool
    {
        return $this->status === self::STATUS_ABERTO;
    }

    public function estaTerminal(): bool
    {
        return $this->status === self::STATUS_GANHO || $this->status === self::STATUS_PERDIDO;
    }

    public function estaExcluido(): bool
    {
        return $this->excluidoEm !== null;
    }

    public function responsavelCompleto(): string
    {
        return trim((string) $this->responsavelNome . ' ' . (string) $this->responsavelSobrenome);
    }

    public function clienteLocal(): string
    {
        $partes = array_filter([$this->clienteCidade, $this->clienteUf], static fn (?string $parte): bool => $parte !== null && $parte !== '');

        return implode('/', $partes);
    }

    /**
     * Representação segura para view/JSON.
     *
     * A chave financeira só existe quando o chamador confirma que o ator pode
     * vê-la. Para colaborador, `valorCentavos` já chega nulo porque a projeção
     * do repositório nem seleciona a coluna.
     *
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
            'servico_id' => $this->servicoId,
            'servico_nome' => $this->servicoNome,
            'etapa' => $this->etapa->value,
            'origem' => $this->origem->value,
            'previsao_fechamento' => $this->previsaoFechamento?->format('Y-m-d'),
            'status' => $this->status,
            'condicao_pagamento' => $this->condicaoPagamento,
            'concorrente' => $this->concorrente,
            'motivo_perda' => $this->motivoPerda,
            'data_fechamento' => $this->dataFechamento?->format('Y-m-d H:i:s'),
            'fechado_por' => $this->fechadoPor,
            'dias_etapa' => $this->diasEtapa,
            'proxima_tarefa' => $this->proximaTarefa?->format('Y-m-d'),
            'criado_por' => $this->criadoPor,
            'criado_em' => $this->criadoEm?->format('Y-m-d H:i:s'),
            'atualizado_em' => $this->atualizadoEm?->format('Y-m-d H:i:s'),
            'excluido_em' => $this->excluidoEm?->format('Y-m-d H:i:s'),
        ];

        if ($incluirValor) {
            $data['valor'] = Money::decimal($this->valorCentavos);
            $data['valor_centavos'] = $this->valorCentavos;
            $data['valor_input'] = Money::input($this->valorCentavos);
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function valorFromRow(array $row): ?int
    {
        if (!array_key_exists('valor', $row) || $row['valor'] === null) {
            return null;
        }

        return Money::fromDecimal((string) $row['valor']);
    }

    private static function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private static function date(mixed $value): ?DateTimeImmutable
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
