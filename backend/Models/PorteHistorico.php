<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Registro imutável de alteração de porte da conta.
 *
 * Guarda o antes/depois (porte e ramo), a ocupação da equipe no momento da
 * revalidação e o autor da alteração.
 */
final readonly class PorteHistorico
{
    public function __construct(
        public int $id,
        public int $contaId,
        public string $porteAnterior,
        public string $porteNovo,
        public string $ramoAnterior,
        public string $ramoNovo,
        public int $usuariosAtivos,
        public int $convitesPendentes,
        public DateTimeImmutable $dadosRevalidadosEm,
        public ?int $alteradoPor,
        public ?string $alteradoPorNome = null,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $nome = trim((string) ($row['alterado_por_nome'] ?? ''));

        return new self(
            id: (int) ($row['id'] ?? 0),
            contaId: (int) ($row['conta_id'] ?? 0),
            porteAnterior: (string) ($row['porte_anterior'] ?? ''),
            porteNovo: (string) ($row['porte_novo'] ?? ''),
            ramoAnterior: (string) ($row['ramo_anterior'] ?? ''),
            ramoNovo: (string) ($row['ramo_novo'] ?? ''),
            usuariosAtivos: (int) ($row['usuarios_ativos'] ?? 0),
            convitesPendentes: (int) ($row['convites_pendentes'] ?? 0),
            dadosRevalidadosEm: self::date($row['dados_revalidados_em'] ?? null) ?? new DateTimeImmutable('@0'),
            alteradoPor: isset($row['alterado_por']) && $row['alterado_por'] !== null
                ? (int) $row['alterado_por']
                : null,
            alteradoPorNome: $nome !== '' ? $nome : null,
        );
    }

    public function totalEquipe(): int
    {
        return $this->usuariosAtivos + $this->convitesPendentes;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'conta_id' => $this->contaId,
            'porte_anterior' => $this->porteAnterior,
            'porte_novo' => $this->porteNovo,
            'ramo_anterior' => $this->ramoAnterior,
            'ramo_novo' => $this->ramoNovo,
            'usuarios_ativos' => $this->usuariosAtivos,
            'convites_pendentes' => $this->convitesPendentes,
            'dados_revalidados_em' => $this->dadosRevalidadosEm->format('Y-m-d H:i:s'),
            'alterado_por' => $this->alteradoPor,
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
