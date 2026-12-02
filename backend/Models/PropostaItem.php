<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Money;

/**
 * Item do orçamento de uma proposta (TASK-15).
 *
 * O item é um value object persistido como JSON na proposta. Os valores são
 * sempre tratados em centavos para evitar erro de arredondamento.
 */
final readonly class PropostaItem
{
    public function __construct(
        public string $descricao,
        public float $quantidade,
        public int $valorUnitarioCentavos,
    ) {}

    /**
     * @param array<string, mixed> $item
     */
    public static function fromArray(array $item): ?self
    {
        $descricao = trim((string) ($item['descricao'] ?? ''));
        $quantidade = self::quantidade($item['quantidade'] ?? null);
        $valorCentavos = self::valorCentavos($item['valor_unitario'] ?? $item['valor_unitario_centavos'] ?? null);

        if ($descricao === '' || $quantidade === null || $valorCentavos === null) {
            return null;
        }

        return new self(
            descricao: mb_substr($descricao, 0, 255, 'UTF-8'),
            quantidade: $quantidade,
            valorUnitarioCentavos: $valorCentavos
        );
    }

    public function totalCentavos(): int
    {
        return (int) round($this->quantidade * $this->valorUnitarioCentavos);
    }

    public function valorUnitarioFormatado(): string
    {
        return Money::format($this->valorUnitarioCentavos);
    }

    public function totalFormatado(): string
    {
        return Money::format($this->totalCentavos());
    }

    public function quantidadeFormatada(): string
    {
        return rtrim(rtrim(number_format($this->quantidade, 2, ',', '.'), '0'), ',');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(bool $incluirValor = true): array
    {
        $data = [
            'descricao' => $this->descricao,
            'quantidade' => $this->quantidade,
            'quantidade_formatada' => $this->quantidadeFormatada(),
        ];

        if ($incluirValor) {
            $data['valor_unitario'] = Money::decimal($this->valorUnitarioCentavos);
            $data['valor_unitario_centavos'] = $this->valorUnitarioCentavos;
            $data['valor_unitario_formatado'] = $this->valorUnitarioFormatado();
            $data['total'] = Money::decimal($this->totalCentavos());
            $data['total_centavos'] = $this->totalCentavos();
            $data['total_formatado'] = $this->totalFormatado();
        }

        return $data;
    }

    private static function quantidade(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            $quantidade = (float) $value;
        } elseif (is_string($value)) {
            $quantidade = (float) str_replace(',', '.', trim($value));
        } else {
            return null;
        }

        return $quantidade > 0 && $quantidade <= 999999 ? $quantidade : null;
    }

    private static function valorCentavos(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value)) {
            return $value >= 0 ? $value : null;
        }

        return Money::toCents($value);
    }
}
