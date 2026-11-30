<?php

declare(strict_types=1);

namespace App\Validation;

use App\Support\Str;

final class EmailValidator
{
    public static function validate(?string $email): bool
    {
        $email = trim((string) $email);

        return $email !== ''
            && mb_strlen($email, 'UTF-8') <= 180
            && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function normalize(?string $email): string
    {
        return Str::lower($email);
    }
}
