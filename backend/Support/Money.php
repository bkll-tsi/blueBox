<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Conversão de valores monetários entre centavos e representações textuais.
 *
 * O domínio e o banco trabalham sempre com inteiros em centavos. Ponto
 * flutuante não é usado para evitar erros de arredondamento.
 */
final class Money
{
    private const MAX_CENTAVOS = 999999999999; // DECIMAL(12,2)

    /**
     * Converte a entrada do usuário (formulário/JSON) em centavos.
     *
     * Aceita "1.234,56", "1234,56", "1234.56", "1234" e "R$ 1.234,56".
     * Retorna null para vazio ou valor inválido/negativo.
     */
    public static function toCents(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value)) {
            if ($value < 0) {
                return null;
            }

            $cents = $value * 100;

            return $cents > self::MAX_CENTAVOS ? null : $cents;
        }

        if (is_float($value) || is_bool($value) || is_array($value) || is_object($value)) {
            // Valores decimais chegam como texto; evitar float por precisão.
            return null;
        }

        $text = trim((string) $value);

        if ($text === '') {
            return null;
        }

        $text = preg_replace('/[^\d,.\-]/u', '', $text) ?? '';

        if ($text === '' || str_contains($text, '-')) {
            return null;
        }

        $hasComma = str_contains($text, ',');
        $hasDot = str_contains($text, '.');

        if ($hasComma && $hasDot) {
            $lastComma = (int) strrpos($text, ',');
            $lastDot = (int) strrpos($text, '.');

            if ($lastComma > $lastDot) {
                // Formato brasileiro: pontos separam milhares, vírgula é decimal.
                $intPart = substr($text, 0, $lastComma);
                $fracPart = substr($text, $lastComma + 1);
                $intPart = str_replace(['.', ','], '', $intPart);
            } else {
                // Formato internacional: vírgulas separam milhares, ponto é decimal.
                $intPart = substr($text, 0, $lastDot);
                $fracPart = substr($text, $lastDot + 1);
                $intPart = str_replace([',', '.'], '', $intPart);
            }
        } elseif ($hasComma) {
            $pos = (int) strrpos($text, ',');
            $intPart = str_replace(',', '', substr($text, 0, $pos));
            $fracPart = substr($text, $pos + 1);
        } elseif ($hasDot) {
            if (substr_count($text, '.') > 1) {
                $intPart = str_replace('.', '', $text);
                $fracPart = '';
            } else {
                [$intPart, $fracPart] = explode('.', $text, 2);
            }
        } else {
            $intPart = $text;
            $fracPart = '';
        }

        if ($fracPart !== '' && strlen($fracPart) > 2) {
            return null;
        }

        $intPart = ltrim($intPart, '0');

        if ($intPart === '') {
            $intPart = '0';
        }

        if (!ctype_digit($intPart) || ($fracPart !== '' && !ctype_digit($fracPart))) {
            return null;
        }

        if (strlen($intPart) > 10) {
            return null;
        }

        $cents = (int) ($intPart . str_pad($fracPart, 2, '0', STR_PAD_LEFT));

        return $cents > self::MAX_CENTAVOS ? null : $cents;
    }

    /**
     * Converte o DECIMAL(12,2) do banco em centavos.
     */
    public static function fromDecimal(?string $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $text = trim($value);

        if ($text === '' || preg_match('/^(-?)(\d+)(?:\.(\d{1,2}))?$/', $text, $match) !== 1) {
            return null;
        }

        $intPart = ltrim($match[2], '0');

        if ($intPart === '') {
            $intPart = '0';
        }

        $cents = (int) ($intPart . str_pad($match[3] ?? '', 2, '0', STR_PAD_LEFT));

        if ($cents > self::MAX_CENTAVOS) {
            return null;
        }

        return $match[1] === '-' ? -$cents : $cents;
    }

    /**
     * Formato decimal aceito pelo banco: 1234.56.
     *
     * Assinatura pública prevista no contrato da base.
     */
    public static function fromCents(int $cents): string
    {
        return self::decimal($cents) ?? '0.00';
    }

    /**
     * Formato decimal aceito pelo banco: 1234.56.
     */
    public static function decimal(?int $cents): ?string
    {
        if ($cents === null) {
            return null;
        }

        $abs = abs($cents);

        return ($cents < 0 ? '-' : '') . intdiv($abs, 100)
            . '.' . str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Formato de edição em português: 1234,56.
     */
    public static function input(?int $cents): string
    {
        $decimal = self::decimal($cents);

        return $decimal === null ? '' : str_replace('.', ',', $decimal);
    }

    /**
     * Formato de exibição em BRL: R$ 1.234,56.
     *
     * Aceita centavos (int) ou um valor decimal em texto ("1234.56").
     */
    public static function format(int|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $cents = is_int($value) ? $value : self::toCents($value);

        if ($cents === null) {
            return '—';
        }

        $abs = abs($cents);
        $integer = number_format(intdiv($abs, 100), 0, ',', '.');

        return ($cents < 0 ? '-' : '') . 'R$ ' . $integer
            . ',' . str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }
}
