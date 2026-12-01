<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Estados do convite de colaborador.
 */
enum StatusConvite: string
{
    case Pendente = 'pendente';
    case Aceito = 'aceito';
    case Cancelado = 'cancelado';
    case Expirado = 'expirado';

    public function isPendente(): bool
    {
        return $this === self::Pendente;
    }

    public function isAceito(): bool
    {
        return $this === self::Aceito;
    }

    public function isCancelado(): bool
    {
        return $this === self::Cancelado;
    }

    public function isExpirado(): bool
    {
        return $this === self::Expirado;
    }
}
