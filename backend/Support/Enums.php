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
        return [
            'Comércio',
            'Indústria',
            'Prestação de Serviços',
        ];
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

    public static function normalizeRamo(string $ramo): string
    {
        $value = trim($ramo);
        $key = mb_strtolower($value, 'UTF-8');
        $legacy = [
            'servicos' => 'Prestação de Serviços',
            'serviços' => 'Prestação de Serviços',
            'industria' => 'Indústria',
            'indústria' => 'Indústria',
            'comercio' => 'Comércio',
            'comércio' => 'Comércio',
            'alimentação' => 'Comércio',
            'automotivo' => 'Prestação de Serviços',
            'beleza' => 'Prestação de Serviços',
            'construção civil' => 'Indústria',
            'educação' => 'Prestação de Serviços',
            'pet' => 'Comércio',
            'tecnologia' => 'Prestação de Serviços',
            'varejo' => 'Comércio',
            'outro' => 'Prestação de Serviços',
        ];

        if (isset($legacy[$key])) {
            return $legacy[$key];
        }

        foreach (self::ramos() as $label) {
            if (mb_strtolower($label, 'UTF-8') === $key) {
                return $label;
            }
        }

        return $value;
    }

    public static function ramoLabel(string $ramo): string
    {
        $label = self::normalizeRamo($ramo);

        return $label !== '' ? $label : 'Prestação de Serviços';
    }
}
