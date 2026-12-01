<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Uso de vagas de colaborador de uma conta.
 * O administrador não entra em ativos; pendentes são convites válidos que reservam vaga.
 */
final readonly class SeatUsage
{
    public function __construct(
        public int $limite,
        public int $ativos,
        public int $pendentes,
        public int $total,
        public int $disponiveis,
    ) {}

    /**
     * @return array<string, int>
     */
    public function toArray(): array
    {
        return [
            'limite' => $this->limite,
            'ativos' => $this->ativos,
            'pendentes' => $this->pendentes,
            'total' => $this->total,
            'disponiveis' => $this->disponiveis,
        ];
    }
}
