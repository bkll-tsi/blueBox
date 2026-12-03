<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\MotivoPerda;
use PDO;

/**
 * Porta de SQL dos motivos de perda personalizados da conta.
 *
 * Os motivos padrão do sistema não são gravados nesta tabela e nunca podem
 * ser excluídos. O repositório não abre transação.
 */
final class MotivoPerdaRepository
{
    private const COLUNAS = 'm.id, m.conta_id, m.nome, m.criado_por, m.criado_em';

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * @return array<int, MotivoPerda>
     */
    public function list(int $contaId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUNAS . '
             FROM motivos_perda m
             WHERE m.conta_id = :conta_id
             ORDER BY m.nome ASC, m.id ASC'
        );
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();

        $motivos = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $motivos[] = MotivoPerda::fromRow($row);
            }
        }

        return $motivos;
    }

    public function find(int $id, int $contaId): ?MotivoPerda
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUNAS . '
             FROM motivos_perda m
             WHERE m.id = :id
               AND m.conta_id = :conta_id
             LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? MotivoPerda::fromRow($row) : null;
    }

    public function existsByNome(int $contaId, string $nome): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1
             FROM motivos_perda
             WHERE conta_id = :conta_id
               AND nome = :nome
             LIMIT 1'
        );
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':nome', $nome, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    public function create(int $contaId, string $nome, int $criadoPor): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO motivos_perda (conta_id, nome, criado_por)
             VALUES (:conta_id, :nome, :criado_por)'
        );
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':nome', $nome, PDO::PARAM_STR);
        $stmt->bindValue(':criado_por', $criadoPor, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    public function delete(int $id, int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM motivos_perda
             WHERE id = :id
               AND conta_id = :conta_id'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, int>
     */
    public function deleteMany(array $ids, int $contaId): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => (int) $id, $ids),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));

        $stmt = $this->pdo->prepare(
            'SELECT id
             FROM motivos_perda
             WHERE conta_id = ?
               AND id IN (' . $placeholders . ')'
        );
        $stmt->bindValue(1, $contaId, PDO::PARAM_INT);

        foreach ($ids as $indice => $id) {
            $stmt->bindValue($indice + 2, $id, PDO::PARAM_INT);
        }

        $stmt->execute();
        $encontrados = [];

        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $encontrados[] = (int) $row['id'];
            }
        }

        if ($encontrados === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($encontrados), '?'));

        $delete = $this->pdo->prepare(
            'DELETE FROM motivos_perda
             WHERE conta_id = ?
               AND id IN (' . $placeholders . ')'
        );
        $delete->bindValue(1, $contaId, PDO::PARAM_INT);

        foreach ($encontrados as $indice => $id) {
            $delete->bindValue($indice + 2, $id, PDO::PARAM_INT);
        }

        $delete->execute();

        return $encontrados;
    }
}
