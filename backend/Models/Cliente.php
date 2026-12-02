<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Cliente do prestador de serviço.
 *
 * A entidade é sempre escopada pela conta proprietária. O total de negócios
 * só é preenchido na listagem (uma única consulta com LEFT JOIN) e permanece
 * zero nas demais leituras.
 */
final readonly class Cliente
{
    public function __construct(
        public int $id,
        public int $contaId,
        public string $nome,
        public ?string $email,
        public ?string $telefone,
        public ?string $documento,
        public ?string $cidade,
        public ?string $uf,
        public ?string $observacoes,
        public int $criadoPor,
        public ?DateTimeImmutable $criadoEm,
        public ?DateTimeImmutable $excluidoEm,
        public int $totalNegocios = 0,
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
            email: self::text($row['email'] ?? null),
            telefone: self::text($row['telefone'] ?? null),
            documento: self::text($row['documento'] ?? null),
            cidade: self::text($row['cidade'] ?? null),
            uf: self::text($row['uf'] ?? null),
            observacoes: self::text($row['observacoes'] ?? null),
            criadoPor: (int) ($row['criado_por'] ?? 0),
            criadoEm: self::date($row['criado_em'] ?? null),
            excluidoEm: self::date($row['excluido_em'] ?? null),
            totalNegocios: (int) ($row['total_negocios'] ?? 0),
        );
    }

    public function estaExcluido(): bool
    {
        return $this->excluidoEm !== null;
    }

    public function comTotalNegocios(int $total): self
    {
        return new self(
            id: $this->id,
            contaId: $this->contaId,
            nome: $this->nome,
            email: $this->email,
            telefone: $this->telefone,
            documento: $this->documento,
            cidade: $this->cidade,
            uf: $this->uf,
            observacoes: $this->observacoes,
            criadoPor: $this->criadoPor,
            criadoEm: $this->criadoEm,
            excluidoEm: $this->excluidoEm,
            totalNegocios: $total,
        );
    }

    /**
     * Representação segura para view/JSON. Documento e telefone seguem sem
     * máscara no domínio; a formatação é responsabilidade da view.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'conta_id' => $this->contaId,
            'nome' => $this->nome,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'documento' => $this->documento,
            'cidade' => $this->cidade,
            'uf' => $this->uf,
            'observacoes' => $this->observacoes,
            'criado_por' => $this->criadoPor,
            'criado_em' => $this->criadoEm?->format('Y-m-d H:i:s'),
            'excluido_em' => $this->excluidoEm?->format('Y-m-d H:i:s'),
            'total_negocios' => $this->totalNegocios,
        ];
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
