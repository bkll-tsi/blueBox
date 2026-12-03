<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Motivo de perda agregado nos últimos 90 dias para o painel.
 */
final readonly class DashboardLossReason
{
    public function __construct(
        public string $motivo,
        public int $total,
    ) {}

    /**
     * @return array{motivo:string,total:int}
     */
    public function toArray(): array
    {
        return [
            'motivo' => $this->motivo,
            'total' => $this->total,
        ];
    }
}
