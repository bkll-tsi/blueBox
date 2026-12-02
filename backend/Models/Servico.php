<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Money;
use DateTimeImmutable;

/**
 * Serviço do catálogo do prestador.
 *
 * O valor de referência é armazenado em centavos. A projeção de colaborador
 * não traz a coluna do banco, portanto o campo permanece nulo nessa leitura.
 * O presenter só inclui a chave financeira quando solicitado explicitamente.
 */
final readonly class Servico
{
    public function __construct(
        public int $id,
        public int $contaId,
        public string $nome,
        public ?string $descricao,
        /** Valor de referência em centavos (nunca float). */
        public ?int $valorReferencia,
        public bool $ativo,
        public ?DateTimeImmutable $criadoEm,
        public ?DateTimeImmutable $excluidoEm,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            contaId: (int) ($row['conta_id'] ?? 0),
            nome: (string) ($row['nome'] ?? ''),
            descricao: self::text($row['descricao'] ?? null),
            valorReferencia: self::valorReferenciaFromRow($row),
            ativo: (int) ($row['ativo'] ?? 1) === 1,
            criadoEm: self::date($row['criado_em'] ?? null),
            excluidoEm: self::date($row['excluido_em'] ?? null),
        );
    }

    public function estaAtivo(): bool
    {
        return $this->ativo;
    }

    public function estaExcluido(): bool
    {
        return $this->excluidoEm !== null;
    }

    /**
     * Representação segura para view/JSON.
     *
     * A chave `valor_referencia` só existe quando o chamador informa que o
     * papel pode vê-la (administrador). Assim, o colaborador nunca recebe a
     * chave, nem mesmo com valor nulo.
     *
     * @return array<string, mixed>
     */
    public function toArray(bool $incluirValorReferencia = false): array
    {
        $data = [
            'id' => $this->id,
            'conta_id' => $this->contaId,
            'nome' => $this->nome,
            'descricao' => $this->descricao,
            'ativo' => $this->ativo,
            'criado_em' => $this->criadoEm?->format('Y-m-d H:i:s'),
            'excluido_em' => $this->excluidoEm?->format('Y-m-d H:i:s'),
        ];

        if ($incluirValorReferencia) {
            $data['valor_referencia'] = Money::decimal($this->valorReferencia);
            $data['valor_referencia_centavos'] = $this->valorReferencia;
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function valorReferenciaFromRow(array $row): ?int
    {
        if (!array_key_exists('valor_referencia', $row) || $row['valor_referencia'] === null) {
            return null;
        }

        return Money::fromDecimal((string) $row['valor_referencia']);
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
