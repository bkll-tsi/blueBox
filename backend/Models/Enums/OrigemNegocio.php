<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Origens aceitas na criação/edição do negócio.
 *
 * "Google Ads" não é uma origem própria: por decisão D-14 ela é registrada
 * como "outro". A normalização também aceita variações legadas.
 */
enum OrigemNegocio: string
{
    case Indicacao = 'indicacao';
    case Instagram = 'instagram';
    case Whatsapp = 'whatsapp';
    case Site = 'site';
    case Outro = 'outro';

    public function label(): string
    {
        return match ($this) {
            self::Indicacao => 'Indicação',
            self::Instagram => 'Instagram',
            self::Whatsapp => 'WhatsApp',
            self::Site => 'Site',
            self::Outro => 'Outro',
        };
    }

    /**
     * @return array<int, array{value:string,label:string}>
     */
    public static function opcoes(): array
    {
        return array_map(
            static fn (self $origem): array => [
                'value' => $origem->value,
                'label' => $origem->label(),
            ],
            self::cases()
        );
    }

    /** @return array<int, string> */
    public static function valores(): array
    {
        return array_map(static fn (self $origem): string => $origem->value, self::cases());
    }

    /**
     * Normaliza a origem recebida do formulário/JSON.
     */
    public static function normalizar(mixed $valor): ?self
    {
        if (!is_string($valor)) {
            return null;
        }

        $texto = mb_strtolower(trim($valor), 'UTF-8');
        $texto = str_replace(
            ['á', 'à', 'â', 'ã', 'é', 'ê', 'í', 'ó', 'ô', 'õ', 'ú', 'ç'],
            ['a', 'a', 'a', 'a', 'e', 'e', 'i', 'o', 'o', 'o', 'u', 'c'],
            $texto
        );

        $texto = preg_replace('/[\s\-]+/', '_', $texto) ?? $texto;

        if (in_array($texto, ['google_ads', 'googleads', 'google', 'google_adwords'], true)) {
            return self::Outro;
        }

        return self::tryFrom($texto);
    }
}
