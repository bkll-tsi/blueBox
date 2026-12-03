<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Motivo de perda de um negócio.
 *
 * Os cinco motivos padrão do sistema não vivem no banco e não podem ser
 * excluídos; a entidade os representa com `id` nulo e `padrao = true`.
 */
final readonly class MotivoPerda
{
    public function __construct(
        public ?int $id,
        public int $contaId,
        public string $nome,
        public bool $padrao,
        public ?int $criadoPor,
        public ?DateTimeImmutable $criadoEm,
    ) {}

    public static function padrao(string $nome, int $contaId): self
    {
        return new self(
            id: null,
            contaId: $contaId,
            nome: $nome,
            padrao: true,
            criadoPor: null,
            criadoEm: null,
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            contaId: (int) ($row['conta_id'] ?? 0),
            nome: (string) ($row['nome'] ?? ''),
            padrao: false,
            criadoPor: isset($row['criado_por']) && $row['criado_por'] !== null
                ? (int) $row['criado_por']
                : null,
            criadoEm: self::date($row['criado_em'] ?? null),
        );
    }

    public function podeExcluir(): bool
    {
        return !$this->padrao && $this->id !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'padrao' => $this->padrao,
        ];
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
