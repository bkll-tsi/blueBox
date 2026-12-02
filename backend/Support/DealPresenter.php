<?php

declare(strict_types=1);

namespace App\Support;

use App\DTO\NegocioOperacional;
use App\Models\Negocio;

/**
 * Serializa negócios por whitelist, conforme o papel do ator.
 *
 * `forColaborador()` nunca materializa valor, mesmo que a entidade tenha
 * chegado de uma projeção administrativa por engano.
 */
final class DealPresenter
{
    public static function forAdmin(Negocio $negocio): NegocioOperacional
    {
        return NegocioOperacional::fromNegocio($negocio, true);
    }

    public static function forColaborador(Negocio $negocio): NegocioOperacional
    {
        return NegocioOperacional::fromNegocio($negocio, false);
    }

    /**
     * @return array<string, mixed>
     */
    public static function present(Negocio $negocio, bool $admin): array
    {
        return ($admin ? self::forAdmin($negocio) : self::forColaborador($negocio))->toArray($admin);
    }
}
