<?php

declare(strict_types=1);

namespace App\Validation;

use App\Support\Cnpj;

final class CnpjValidator
{
    public static function validate(?string $cnpj): bool
    {
        return Cnpj::validate($cnpj);
    }
}
