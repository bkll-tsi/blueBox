<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Estados possíveis de uma conta.
 */
enum StatusConta: string
{
    case Trial = 'trial';
    case Ativo = 'ativo';
    case Bloqueado = 'bloqueado';
    case Excluido = 'excluido';

    public function isTrial(): bool
    {
        return $this === self::Trial;
    }

    public function isAtivo(): bool
    {
        return $this === self::Ativo;
    }

    public function isBloqueado(): bool
    {
        return $this === self::Bloqueado;
    }

    public function isExcluido(): bool
    {
        return $this === self::Excluido;
    }
}
