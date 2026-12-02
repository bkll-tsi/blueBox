<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Tarefa vinculada a um negócio.
 *
 * A entidade é sempre escopada pela conta proprietária e pelo negócio. O
 * responsável chega preenchido nas leituras que fazem o join com `usuarios`.
 * A exclusão é lógica por status (`cancelada`), preservando o histórico e a
 * Agenda.
 */
final readonly class Tarefa
{
    public const STATUS_PENDENTE = 'pendente';
    public const STATUS_CONCLUIDA = 'concluida';
    public const STATUS_CANCELADA = 'cancelada';

    public const STATUS_VALIDOS = [
        self::STATUS_PENDENTE,
        self::STATUS_CONCLUIDA,
        self::STATUS_CANCELADA,
    ];

    public function __construct(
        public int $id,
        public int $contaId,
        public int $negocioId,
        public string $titulo,
        public ?string $descricao,
        public ?DateTimeImmutable $prazo,
        public string $status,
        public int $responsavelId,
        public int $criadoPor,
        public ?DateTimeImmutable $concluidoEm,
        public ?DateTimeImmutable $criadoEm,
        public ?DateTimeImmutable $atualizadoEm,
        public ?string $responsavelNome = null,
        public ?string $responsavelSobrenome = null,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $status = (string) ($row['status'] ?? self::STATUS_PENDENTE);

        return new self(
            id: (int) ($row['id'] ?? 0),
            contaId: (int) ($row['conta_id'] ?? 0),
            negocioId: (int) ($row['negocio_id'] ?? 0),
            titulo: (string) ($row['titulo'] ?? ''),
            descricao: self::text($row['descricao'] ?? null),
            prazo: self::date($row['prazo'] ?? null),
            status: in_array($status, self::STATUS_VALIDOS, true) ? $status : self::STATUS_PENDENTE,
            responsavelId: (int) ($row['responsavel_id'] ?? 0),
            criadoPor: (int) ($row['criado_por'] ?? 0),
            concluidoEm: self::date($row['concluido_em'] ?? null),
            criadoEm: self::date($row['criado_em'] ?? null),
            atualizadoEm: self::date($row['atualizado_em'] ?? null),
            responsavelNome: self::text($row['responsavel_nome'] ?? null),
            responsavelSobrenome: self::text($row['responsavel_sobrenome'] ?? null),
        );
    }

    public function estaPendente(): bool
    {
        return $this->status === self::STATUS_PENDENTE;
    }

    public function estaConcluida(): bool
    {
        return $this->status === self::STATUS_CONCLUIDA;
    }

    public function estaCancelada(): bool
    {
        return $this->status === self::STATUS_CANCELADA;
    }

    public function estaAtrasada(?DateTimeImmutable $agora = null): bool
    {
        if (!$this->estaPendente() || $this->prazo === null) {
            return false;
        }

        return $this->prazo < ($agora ?? new DateTimeImmutable());
    }

    public function responsavelCompleto(): string
    {
        return trim((string) $this->responsavelNome . ' ' . (string) $this->responsavelSobrenome);
    }

    public function iniciaisResponsavel(): string
    {
        $iniciais = mb_substr((string) $this->responsavelNome, 0, 1, 'UTF-8')
            . mb_substr((string) $this->responsavelSobrenome, 0, 1, 'UTF-8');

        $iniciais = mb_strtoupper($iniciais, 'UTF-8');

        return $iniciais !== '' ? $iniciais : '?';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_CONCLUIDA => 'Concluída',
            self::STATUS_CANCELADA => 'Cancelada',
            default => 'Pendente',
        };
    }

    /**
     * Representação segura para view/JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'conta_id' => $this->contaId,
            'negocio_id' => $this->negocioId,
            'titulo' => $this->titulo,
            'descricao' => $this->descricao,
            'prazo' => $this->prazo?->format('Y-m-d H:i:s'),
            'prazo_input' => $this->prazo?->format('Y-m-d\TH:i'),
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'responsavel_id' => $this->responsavelId,
            'responsavel_nome' => $this->responsavelCompleto(),
            'criado_por' => $this->criadoPor,
            'concluido_em' => $this->concluidoEm?->format('Y-m-d H:i:s'),
            'criado_em' => $this->criadoEm?->format('Y-m-d H:i:s'),
            'atualizado_em' => $this->atualizadoEm?->format('Y-m-d H:i:s'),
            'atrasada' => $this->estaAtrasada(),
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
