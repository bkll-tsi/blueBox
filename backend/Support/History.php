<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Database;
use PDO;
use RuntimeException;

/**
 * Histórico transacional do negócio.
 *
 * O chamador é dono da transação: este helper apenas executa o INSERT. O
 * `conta_id` e o `usuario_id` vêm sempre da sessão autenticada.
 *
 * Dados financeiros são proibidos no histórico. Além de os chamadores nunca
 * enviarem valores, a sanitização remove recursivamente chaves que possam
 * carregar montante (valor, preço, ticket etc.) antes de serializar o JSON.
 */
final class History
{
    private const TIPOS = ['criacao', 'etapa', 'edicao', 'interacao', 'tarefa', 'documento', 'proposta', 'pessoa', 'ganho', 'perda', 'execucao'];

    /**
     * @param array<string, mixed> $dados
     */
    public static function log(int $negocioId, string $tipo, string $descricao, array $dados = []): void
    {
        if ($negocioId <= 0) {
            throw new RuntimeException('Histórico exige um negócio válido.');
        }

        $contaId = Auth::contaId();

        if ($contaId <= 0) {
            throw new RuntimeException('Histórico exige uma conta autenticada.');
        }

        $tipo = trim($tipo);
        $tipo = $tipo === '' ? 'edicao' : mb_substr($tipo, 0, 20, 'UTF-8');

        if (!in_array($tipo, self::TIPOS, true)) {
            $tipo = 'edicao';
        }

        $descricao = mb_substr(trim($descricao), 0, 255, 'UTF-8');
        $dados = self::sanitizar($dados);

        $json = null;
        if ($dados !== []) {
            $encoded = json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $json = $encoded === false ? null : $encoded;
        }

        $usuarioId = Auth::id();

        $stmt = Database::pdo()->prepare(
            'INSERT INTO negocio_historico
                (negocio_id, conta_id, usuario_id, tipo, descricao, dados_json, criado_em)
             VALUES
                (:negocio_id, :conta_id, :usuario_id, :tipo, :descricao, :dados_json, NOW())'
        );
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId > 0 ? $usuarioId : null, $usuarioId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':tipo', $tipo, PDO::PARAM_STR);
        $stmt->bindValue(':descricao', $descricao, PDO::PARAM_STR);
        $stmt->bindValue(':dados_json', $json, $json === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->execute();
    }

    /**
     * Remove o histórico de uma tarefa excluída fisicamente.
     *
     * A exclusão acontece na mesma transação do TaskService. Eventos de outros
     * tipos são preservados.
     */
    public static function deleteTask(int $negocioId, int $contaId, int $tarefaId): void
    {
        if ($negocioId <= 0 || $contaId <= 0 || $tarefaId <= 0) {
            return;
        }

        $stmt = Database::pdo()->prepare(
            "DELETE FROM negocio_historico
             WHERE negocio_id = :negocio_id
               AND conta_id = :conta_id
               AND tipo = 'tarefa'
               AND JSON_UNQUOTE(JSON_EXTRACT(dados_json, '$.tarefa_id')) = :tarefa_id"
        );
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':tarefa_id', (string) $tarefaId, PDO::PARAM_STR);
        $stmt->execute();
    }

    /**
     * Remove recursivamente qualquer chave com semântica financeira.
     *
     * @param array<string|int, mixed> $dados
     * @return array<string|int, mixed>
     */
    private static function sanitizar(array $dados): array
    {
        $limpos = [];

        foreach ($dados as $chave => $valor) {
            if (is_string($chave) && preg_match('/valor|preco|preço|ticket|montante|faturamento/i', $chave) === 1) {
                continue;
            }

            if (is_array($valor)) {
                $valor = self::sanitizar($valor);
            }

            if (is_string($valor)) {
                $valor = mb_substr($valor, 0, 500, 'UTF-8');
            }

            $limpos[$chave] = $valor;
        }

        return $limpos;
    }
}
