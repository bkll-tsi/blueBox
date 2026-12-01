<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\DTO\SeatUsage;
use RuntimeException;

/**
 * Não há vaga livre para um novo convite. HTTP 409.
 */
final class SeatLimitException extends RuntimeException
{
    public function __construct(
        string $message = 'Não há vaga disponível.',
        public readonly ?SeatUsage $uso = null,
    ) {
        parent::__construct($message, 409);
    }
}
