<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Enums\StatusConta;
use DateTimeImmutable;

/**
 * Conta (empresa/titular) com as regras de status e trial.
 */
final readonly class Conta
{
    public function __construct(
        public int $id,
        public string $nomeEmpresa,
        public StatusConta $statusConta,
        public ?DateTimeImmutable $trialFim,
        public ?string $planoCodigo,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row, int $id): self
    {
        return new self(
            id: $id,
            nomeEmpresa: (string) ($row['nome_empresa'] ?? ''),
            statusConta: StatusConta::from((string) ($row['status_conta'] ?? StatusConta::Trial->value)),
            trialFim: self::date($row['trial_fim'] ?? null),
            planoCodigo: isset($row['plano_codigo']) && $row['plano_codigo'] !== ''
                ? (string) $row['plano_codigo']
                : null,
        );
    }

    public function trialExpirado(?DateTimeImmutable $agora = null): bool
    {
        if (!$this->statusConta->isTrial() || $this->trialFim === null) {
            return false;
        }

        return $this->trialFim < ($agora ?? new DateTimeImmutable());
    }

    /**
     * Conta que não pode acessar as rotas administrativas.
     */
    public function restrita(?DateTimeImmutable $agora = null): bool
    {
        return $this->statusConta->isBloqueado()
            || $this->statusConta->isExcluido()
            || $this->trialExpirado($agora);
    }

    public function isAtiva(): bool
    {
        return $this->statusConta->isAtivo();
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nome_empresa' => $this->nomeEmpresa,
            'status_conta' => $this->statusConta->value,
            'trial_fim' => $this->trialFim?->format('Y-m-d H:i:s'),
            'plano_codigo' => $this->planoCodigo,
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
