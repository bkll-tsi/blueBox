<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Database;
use Throwable;

/**
 * Contadores de rate limit em janela fixa.
 */
final class RateLimit
{
    /**
     * Registra um acesso e retorna se ele está permitido.
     *
     * @return array{allowed:bool,count:int,limit:int,retry_after:int}
     */
    public static function hit(string $key, int $limit, int $windowSeconds): array
    {
        $limit = max(1, $limit);
        $windowSeconds = max(1, $windowSeconds);
        $now = time();
        $windowStartTs = intdiv($now, $windowSeconds) * $windowSeconds;
        $windowStart = date('Y-m-d H:i:s', $windowStartTs);
        $retryAfter = max(1, $windowStartTs + $windowSeconds - $now);

        try {
            $pdo = Database::pdo();
            $stmt = $pdo->prepare(
                'INSERT INTO rate_limits (chave, janela_inicio, contador)
                 VALUES (:chave, :janela, 1)
                 ON DUPLICATE KEY UPDATE contador = contador + 1'
            );
            $stmt->execute(['chave' => $key, 'janela' => $windowStart]);

            $stmt = $pdo->prepare('SELECT contador FROM rate_limits WHERE chave = :chave AND janela_inicio = :janela LIMIT 1');
            $stmt->execute(['chave' => $key, 'janela' => $windowStart]);
            $count = (int) ($stmt->fetchColumn() ?: 1);
        } catch (Throwable $e) {
            // A tabela de rate limit é uma proteção adicional; não bloqueia o fluxo se indisponível.
            Logger::app('Falha ao registrar rate limit.', ['erro' => $e->getMessage()]);
            return ['allowed' => true, 'count' => 0, 'limit' => $limit, 'retry_after' => $retryAfter];
        }

        return [
            'allowed' => $count <= $limit,
            'count' => $count,
            'limit' => $limit,
            'retry_after' => $retryAfter,
        ];
    }

    /** @return array{0:int,1:int} */
    public static function policy(string $key): array
    {
        return match ($key) {
            'cadastro:ip' => [3, 3600],
            'confirmacao:ip' => [20, 900],
            'login' => [20, 900],
            'login:ip' => [20, 900],
            // Proteção por IP; o limite de 5/h por e-mail+IP é aplicado no service.
            'recuperacao' => [20, 3600],
            'upload' => [30, 3600],
            default => [120, 60],
        };
    }
}
