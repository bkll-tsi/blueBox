<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Listas fechadas usadas no cadastro.
 */
final class Enums
{
    /** @return array<int, string> */
    public static function portes(): array
    {
        return ['MEI', 'ME', 'EPP'];
    }

    /** @return array<int, string> */
    public static function ramos(): array
    {
        return ['servicos', 'industria'];
    }

    /** @return array<int, string> */
    public static function ufs(): array
    {
        return [
            'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
            'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
        ];
    }

    public static function isUf(string $uf): bool
    {
        return in_array(strtoupper($uf), self::ufs(), true);
    }

    public static function ramoLabel(string $ramo): string
    {
        return $ramo === 'industria' ? 'Indústria' : 'Serviços';
    }
}
