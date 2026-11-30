<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Estados possíveis de um usuário.
 */
enum StatusUsuario: string
{
    case Pendente = 'pendente';
    case Ativo = 'ativo';
    case Inativo = 'inativo';

    public function isAtivo(): bool
    {
        return $this === self::Ativo;
    }

    public function isPendente(): bool
    {
        return $this === self::Pendente;
    }
}
