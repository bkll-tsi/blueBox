<?php

declare(strict_types=1);

namespace App\Validation;

use App\Support\Str;

/**
 * Política de senha do Blue Box.
 */
final class PasswordValidator
{
    private const FORBIDDEN = ['"', "'", '\\', '<', '>'];

    public static function validate(string $senha, string $email = '', string $nome = '', string $sobrenome = ''): bool
    {
        return self::errors($senha, $email, $nome, $sobrenome) === [];
    }

    /** @return array<int, string> */
    public static function errors(string $senha, string $email = '', string $nome = '', string $sobrenome = ''): array
    {
        $errors = [];
        $length = mb_strlen($senha, 'UTF-8');

        if ($length < 12 || $length > 128) {
            $errors[] = 'A senha deve ter entre 12 e 128 caracteres.';
        }

        if (preg_match('/[A-Z]/u', $senha) !== 1) {
            $errors[] = 'A senha deve ter pelo menos uma letra maiúscula.';
        }

        if (preg_match('/[a-z]/u', $senha) !== 1) {
            $errors[] = 'A senha deve ter pelo menos uma letra minúscula.';
        }

        if (preg_match('/[0-9]/u', $senha) !== 1) {
            $errors[] = 'A senha deve ter pelo menos um número.';
        }

        if (!self::hasSpecialCharacter($senha)) {
            $errors[] = 'A senha deve ter pelo menos um caractere especial.';
        }

        foreach (self::FORBIDDEN as $char) {
            if (str_contains($senha, $char)) {
                $errors[] = 'A senha não pode conter os caracteres " \' \\ < >.';
                break;
            }
        }

        $plain = Str::lower($senha);
        $email = Str::lower($email);
        $nome = Str::lower($nome);
        $sobrenome = Str::lower($sobrenome);

        if ($plain !== '' && ($plain === $email || $plain === $nome || ($sobrenome !== '' && $plain === $sobrenome))) {
            $errors[] = 'A senha não pode ser igual ao seu nome ou e-mail.';
        }

        return $errors;
    }

    /**
     * Checklist para a interface (o servidor continua sendo autoritativo).
     *
     * @return array{length:bool,upper:bool,lower:bool,number:bool,special:bool,forbidden:bool}
     */
    public static function checklist(string $senha): array
    {
        $forbidden = true;
        foreach (self::FORBIDDEN as $char) {
            if (str_contains($senha, $char)) {
                $forbidden = false;
                break;
            }
        }

        $length = mb_strlen($senha, 'UTF-8');

        return [
            'length' => $length >= 12 && $length <= 128,
            'upper' => preg_match('/[A-Z]/u', $senha) === 1,
            'lower' => preg_match('/[a-z]/u', $senha) === 1,
            'number' => preg_match('/[0-9]/u', $senha) === 1,
            'special' => self::hasSpecialCharacter($senha),
            'forbidden' => $forbidden,
        ];
    }

    /**
     * Letras (inclusive acentuadas), números e espaços não contam como especiais.
     */
    private static function hasSpecialCharacter(string $senha): bool
    {
        return preg_match('/[^\p{L}\p{M}\p{N}\s]/u', $senha) === 1;
    }
}
