<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Money;
use DateTimeImmutable;

/**
 * Proposta comercial registrada em um negócio (TASK-15).
 *
 * Cada registro é uma versão enviada ao cliente: não há edição no MVP. O valor
 * é materializado em centavos e nunca trafega como float. A entidade também
 * carrega os dados do autor para exibição do histórico.
 */
final readonly class Proposta
{
    public const APROVACAO_PENDENTE = 'pendente';
    public const APROVACAO_APROVADA = 'aprovada';
    public const APROVACAO_RECUSADA = 'recusada';

    public function __construct(
        public int $id,
        public int $contaId,
        public int $negocioId,
        public string $descricao,
        public ?string $condicaoPagamento,
        public ?int $valorCentavos,
        public int $criadoPor,
        public ?DateTimeImmutable $criadoEm,
        public ?DateTimeImmutable $excluidoEm,
        public ?string $autorNome = null,
        public ?string $autorSobrenome = null,
        public ?string $statusAprovacao = null,
        public ?int $aprovacaoSolicitadaPor = null,
        public ?DateTimeImmutable $aprovacaoSolicitadaEm = null,
        public ?int $aprovacaoDecididaPor = null,
        public ?DateTimeImmutable $aprovacaoDecididaEm = null,
        public ?string $aprovacaoMotivo = null,
        public ?string $solicitanteNome = null,
        public ?string $solicitanteSobrenome = null,
        public ?string $decisorNome = null,
        public ?string $decisorSobrenome = null,
        public ?string $negocioTitulo = null,
        public ?string $clienteNome = null,
        public array $itens = [],
        public float $descontoPercentual = 0.0,
        public ?int $custoCentavos = null,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            contaId: (int) ($row['conta_id'] ?? 0),
            negocioId: (int) ($row['negocio_id'] ?? 0),
            descricao: (string) ($row['descricao'] ?? ''),
            condicaoPagamento: self::text($row['condicao_pagamento'] ?? null),
            valorCentavos: self::valorFromRow($row),
            criadoPor: (int) ($row['criado_por'] ?? 0),
            criadoEm: self::date($row['criado_em'] ?? null),
            excluidoEm: self::date($row['excluido_em'] ?? null),
            autorNome: self::text($row['autor_nome'] ?? $row['criado_por_nome'] ?? null),
            autorSobrenome: self::text($row['autor_sobrenome'] ?? $row['criado_por_sobrenome'] ?? null),
            statusAprovacao: self::statusAprovacao($row['aprovacao_status'] ?? null),
            aprovacaoSolicitadaPor: isset($row['aprovacao_solicitada_por']) && $row['aprovacao_solicitada_por'] !== null
                ? (int) $row['aprovacao_solicitada_por']
                : null,
            aprovacaoSolicitadaEm: self::date($row['aprovacao_solicitada_em'] ?? null),
            aprovacaoDecididaPor: isset($row['aprovacao_decidida_por']) && $row['aprovacao_decidida_por'] !== null
                ? (int) $row['aprovacao_decidida_por']
                : null,
            aprovacaoDecididaEm: self::date($row['aprovacao_decidida_em'] ?? null),
            aprovacaoMotivo: self::text($row['aprovacao_motivo'] ?? null),
            solicitanteNome: self::text($row['solicitante_nome'] ?? null),
            solicitanteSobrenome: self::text($row['solicitante_sobrenome'] ?? null),
            decisorNome: self::text($row['decisor_nome'] ?? null),
            decisorSobrenome: self::text($row['decisor_sobrenome'] ?? null),
            negocioTitulo: self::text($row['negocio_titulo'] ?? null),
            clienteNome: self::text($row['cliente_nome'] ?? null),
            itens: self::itensFromRow($row['itens_json'] ?? null),
            descontoPercentual: max(0, min(100, (float) ($row['desconto_percentual'] ?? 0))),
            custoCentavos: self::valorColumn($row, 'custo_estimado'),
        );
    }

    public function autorCompleto(): string
    {
        $nome = trim((string) $this->autorNome . ' ' . (string) $this->autorSobrenome);

        return $nome === '' ? 'Usuário' : $nome;
    }

    public function valorFormatado(): string
    {
        return $this->valorCentavos === null
            ? 'Sem valor informado'
            : Money::format($this->valorCentavos);
    }

    public function subtotalCentavos(): int
    {
        $total = 0;

        foreach ($this->itens as $item) {
            if ($item instanceof PropostaItem) {
                $total += $item->totalCentavos();
            }
        }

        return $total > 0 ? $total : (int) ($this->valorCentavos ?? 0);
    }

    public function subtotalFormatado(): string
    {
        return Money::format($this->subtotalCentavos());
    }

    public function descontoCentavos(): int
    {
        return (int) round($this->subtotalCentavos() * ($this->descontoPercentual / 100));
    }

    public function descontoFormatado(): string
    {
        return Money::format($this->descontoCentavos());
    }

    public function totalCentavos(): int
    {
        return $this->valorCentavos ?? max(0, $this->subtotalCentavos() - $this->descontoCentavos());
    }

    public function totalFormatado(): string
    {
        return Money::format($this->totalCentavos());
    }

    public function custoFormatado(): string
    {
        return $this->custoCentavos === null ? '—' : Money::format($this->custoCentavos);
    }

    public function margemPercentual(): ?float
    {
        if ($this->custoCentavos === null || $this->totalCentavos() <= 0) {
            return null;
        }

        return (($this->totalCentavos() - $this->custoCentavos) / $this->totalCentavos()) * 100;
    }

    public function margemFormatada(): string
    {
        $margem = $this->margemPercentual();

        return $margem === null ? '—' : number_format($margem, 0, ',', '.') . '%';
    }

    public function margemBaixa(): bool
    {
        $margem = $this->margemPercentual();

        return $margem !== null && $margem < 22;
    }

    public function aprovacaoPendente(): bool
    {
        return $this->statusAprovacao === self::APROVACAO_PENDENTE;
    }

    public function aprovacaoAprovada(): bool
    {
        return $this->statusAprovacao === self::APROVACAO_APROVADA;
    }

    public function aprovacaoRecusada(): bool
    {
        return $this->statusAprovacao === self::APROVACAO_RECUSADA;
    }

    public function podeSolicitarAprovacao(): bool
    {
        return $this->statusAprovacao === null || $this->aprovacaoRecusada();
    }

    public function aprovacaoLabel(): string
    {
        return match ($this->statusAprovacao) {
            self::APROVACAO_PENDENTE => 'Aguardando aprovação',
            self::APROVACAO_APROVADA => 'Aprovada',
            self::APROVACAO_RECUSADA => 'Recusada',
            default => 'Sem solicitação',
        };
    }

    public function solicitanteCompleto(): string
    {
        $nome = trim((string) $this->solicitanteNome . ' ' . (string) $this->solicitanteSobrenome);

        return $nome === '' ? 'Convidado' : $nome;
    }

    public function decisorCompleto(): string
    {
        $nome = trim((string) $this->decisorNome . ' ' . (string) $this->decisorSobrenome);

        return $nome === '' ? 'Administrador' : $nome;
    }

    /**
     * Representação usada apenas na fronteira administrativa (JSON/view).
     *
     * @return array<string, mixed>
     */
    public function toArray(bool $incluirValor = true): array
    {
        $data = [
            'id' => $this->id,
            'conta_id' => $this->contaId,
            'negocio_id' => $this->negocioId,
            'negocio_titulo' => $this->negocioTitulo,
            'cliente_nome' => $this->clienteNome,
            'descricao' => $this->descricao,
            'condicao_pagamento' => $this->condicaoPagamento,
            'criado_por' => $this->criadoPor,
            'criado_por_nome' => $this->autorCompleto(),
            'criado_em' => $this->criadoEm?->format('Y-m-d H:i:s'),
            'excluido_em' => $this->excluidoEm?->format('Y-m-d H:i:s'),
            'aprovacao_status' => $this->statusAprovacao,
            'aprovacao_label' => $this->aprovacaoLabel(),
            'aprovacao_solicitada_por' => $this->aprovacaoSolicitadaPor,
            'aprovacao_solicitante' => $this->solicitanteCompleto(),
            'aprovacao_solicitada_em' => $this->aprovacaoSolicitadaEm?->format('Y-m-d H:i:s'),
            'aprovacao_decidida_por' => $this->aprovacaoDecididaPor,
            'aprovacao_decisor' => $this->decisorCompleto(),
            'aprovacao_decidida_em' => $this->aprovacaoDecididaEm?->format('Y-m-d H:i:s'),
            'aprovacao_motivo' => $this->aprovacaoMotivo,
        ];

        if ($incluirValor) {
            $data['valor'] = Money::decimal($this->valorCentavos);
            $data['valor_centavos'] = $this->valorCentavos;
            $data['valor_formatado'] = $this->valorFormatado();
            $data['subtotal'] = Money::decimal($this->subtotalCentavos());
            $data['subtotal_formatado'] = $this->subtotalFormatado();
            $data['desconto_percentual'] = $this->descontoPercentual;
            $data['desconto'] = Money::decimal($this->descontoCentavos());
            $data['desconto_formatado'] = $this->descontoFormatado();
            $data['total'] = Money::decimal($this->totalCentavos());
            $data['total_formatado'] = $this->totalFormatado();
            $data['custo_estimado'] = Money::decimal($this->custoCentavos);
            $data['custo_formatado'] = $this->custoFormatado();
            $data['margem_percentual'] = $this->margemPercentual();
            $data['margem_formatada'] = $this->margemFormatada();
            $data['itens'] = array_map(
                static fn (PropostaItem $item): array => $item->toArray(true),
                $this->itens
            );
        } else {
            $data['itens'] = array_map(
                static fn (PropostaItem $item): array => $item->toArray(false),
                $this->itens
            );
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function valorFromRow(array $row): ?int
    {
        return self::valorColumn($row, 'valor');
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function valorColumn(array $row, string $column): ?int
    {
        if (!array_key_exists($column, $row) || $row[$column] === null) {
            return null;
        }

        return Money::fromDecimal((string) $row[$column]);
    }

    /**
     * @return array<int, PropostaItem>
     */
    private static function itensFromRow(mixed $json): array
    {
        if (!is_string($json) || trim($json) === '') {
            return [];
        }

        $decoded = json_decode($json, true);

        if (!is_array($decoded)) {
            return [];
        }

        $itens = [];
        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }

            $propostaItem = PropostaItem::fromArray($item);
            if ($propostaItem !== null) {
                $itens[] = $propostaItem;
            }
        }

        return $itens;
    }

    private static function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private static function statusAprovacao(mixed $value): ?string
    {
        $value = self::text($value);

        return in_array($value, [
            self::APROVACAO_PENDENTE,
            self::APROVACAO_APROVADA,
            self::APROVACAO_RECUSADA,
        ], true) ? $value : null;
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
