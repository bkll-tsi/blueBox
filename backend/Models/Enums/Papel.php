<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Papéis de usuário previstos na matriz de permissões.
 */
enum Papel: string
{
    case Administrador = 'administrador';
    case Colaborador = 'colaborador';

    public function isAdmin(): bool
    {
        return $this === self::Administrador;
    }
}
