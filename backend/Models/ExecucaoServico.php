<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Serviço contratado em execução.
 *
 * A execução nasce ao ganhar um negócio com serviço vinculado (TASK-18). Os
 * campos de contexto (serviço, cliente, responsável e negócio) só chegam
 * preenchidos quando a consulta faz os joins; nas demais leituras ficam nulos.
 */
final readonly class ExecucaoServico
{
    public const STATUS_PLANEJADO = 'planejado';
    public const STATUS_EM_EXECUCAO = 'em_execucao';
    public const STATUS_PAUSADO = 'pausado';
    public const STATUS_CONCLUIDO = 'concluido';
    public const STATUS_CANCELADO = 'cancelado';

    public function __construct(
        public int $id,
        public int $contaId,
        public int $negocioId,
        public int $servicoId,
        public int $clienteId,
        public int $responsavelId,
        public string $status,
        public ?DateTimeImmutable $prazo,
        public ?DateTimeImmutable $iniciadoEm,
        public ?DateTimeImmutable $concluidoEm,
        public ?string $observacoes,
        public ?DateTimeImmutable $criadoEm,
        public ?string $servicoNome = null,
        public ?string $clienteNome = null,
        public ?string $responsavelNome = null,
        public ?string $responsavelSobrenome = null,
        public ?string $negocioTitulo = null,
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
            servicoId: (int) ($row['servico_id'] ?? 0),
            clienteId: (int) ($row['cliente_id'] ?? 0),
            responsavelId: (int) ($row['responsavel_id'] ?? 0),
            status: (string) ($row['status'] ?? self::STATUS_PLANEJADO),
            prazo: self::date($row['prazo'] ?? null),
            iniciadoEm: self::date($row['iniciado_em'] ?? null),
            concluidoEm: self::date($row['concluido_em'] ?? null),
            observacoes: self::text($row['observacoes'] ?? null),
            criadoEm: self::date($row['criado_em'] ?? null),
            servicoNome: self::text($row['servico_nome'] ?? null),
            clienteNome: self::text($row['cliente_nome'] ?? null),
            responsavelNome: self::text($row['responsavel_nome'] ?? null),
            responsavelSobrenome: self::text($row['responsavel_sobrenome'] ?? null),
            negocioTitulo: self::text($row['negocio_titulo'] ?? null),
        );
    }

    public function estaAtrasada(?DateTimeImmutable $hoje = null): bool
    {
        if ($this->prazo === null) {
            return false;
        }

        if (!in_array($this->status, [
            self::STATUS_PLANEJADO,
            self::STATUS_EM_EXECUCAO,
            self::STATUS_PAUSADO,
        ], true)) {
            return false;
        }

        $hoje = ($hoje ?? new DateTimeImmutable('today'))->setTime(0, 0, 0);

        return $this->prazo->setTime(0, 0, 0) < $hoje;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PLANEJADO => 'Planejado',
            self::STATUS_EM_EXECUCAO => 'Em execução',
            self::STATUS_PAUSADO => 'Pausado',
            self::STATUS_CONCLUIDO => 'Concluído',
            self::STATUS_CANCELADO => 'Cancelado',
            default => ucfirst($this->status),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'conta_id' => $this->contaId,
            'negocio_id' => $this->negocioId,
            'servico_id' => $this->servicoId,
            'cliente_id' => $this->clienteId,
            'responsavel_id' => $this->responsavelId,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'prazo' => $this->prazo?->format('Y-m-d'),
            'iniciado_em' => $this->iniciadoEm?->format('Y-m-d H:i:s'),
            'concluido_em' => $this->concluidoEm?->format('Y-m-d H:i:s'),
            'observacoes' => $this->observacoes,
            'criado_em' => $this->criadoEm?->format('Y-m-d H:i:s'),
            'servico_nome' => $this->servicoNome,
            'cliente_nome' => $this->clienteNome,
            'responsavel_nome' => $this->responsavelNome,
            'responsavel_sobrenome' => $this->responsavelSobrenome,
            'negocio_titulo' => $this->negocioTitulo,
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
