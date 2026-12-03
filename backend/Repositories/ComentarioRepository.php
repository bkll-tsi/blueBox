<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\ComentarioNegocio;
use PDO;
use RuntimeException;

/**
 * Única porta de SQL da tabela `negocio_comentarios` (TASK-12).
 *
 * Toda leitura e escrita é escopada por `conta_id` e `negocio_id`. As alterações
 * e exclusões incluem `usuario_id` para reforçar a autoria no banco. O
 * repositório não abre transação: o CommentService é o dono.
 */
final class ComentarioRepository
{
    private const COLUNAS = 'c.id, c.conta_id, c.negocio_id, c.usuario_id, c.conteudo,
                             c.criado_em, c.atualizado_em,
                             u.nome AS usuario_nome, u.sobrenome AS usuario_sobrenome';

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * @return array<int, ComentarioNegocio>
     */
    public function listByNegocio(int $negocioId, int $contaId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUNAS . '
             FROM negocio_comentarios c
             LEFT JOIN usuarios u
               ON u.id = c.usuario_id
              AND u.conta_id = c.conta_id
             WHERE c.negocio_id = :negocio_id
               AND c.conta_id = :conta_id
             ORDER BY c.criado_em DESC, c.id DESC'
        );
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();

        $comentarios = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $comentarios[] = ComentarioNegocio::fromRow($row);
            }
        }

        return $comentarios;
    }

    public function find(int $id, int $negocioId, int $contaId): ?ComentarioNegocio
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUNAS . '
             FROM negocio_comentarios c
             LEFT JOIN usuarios u
               ON u.id = c.usuario_id
              AND u.conta_id = c.conta_id
             WHERE c.id = :id
               AND c.negocio_id = :negocio_id
               AND c.conta_id = :conta_id
             LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? ComentarioNegocio::fromRow($row) : null;
    }

    public function create(
        int $contaId,
        int $negocioId,
        int $usuarioId,
        string $conteudo
    ): ComentarioNegocio {
        $stmt = $this->pdo->prepare(
            'INSERT INTO negocio_comentarios
                (conta_id, negocio_id, usuario_id, conteudo, criado_em)
             VALUES
                (:conta_id, :negocio_id, :usuario_id, :conteudo, NOW())'
        );
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue(':conteudo', $conteudo, PDO::PARAM_STR);
        $stmt->execute();

        $id = (int) $this->pdo->lastInsertId();
        $comentario = $this->find($id, $negocioId, $contaId);

        if ($comentario === null) {
            throw new RuntimeException('Comentário criado não encontrado.');
        }

        return $comentario;
    }

    public function update(
        int $id,
        int $negocioId,
        int $contaId,
        int $usuarioId,
        string $conteudo
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE negocio_comentarios
             SET conteudo = :conteudo, atualizado_em = NOW()
             WHERE id = :id
               AND negocio_id = :negocio_id
               AND conta_id = :conta_id
               AND usuario_id = :usuario_id'
        );
        $stmt->execute([
            'id' => $id,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
            'usuario_id' => $usuarioId,
            'conteudo' => $conteudo,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function delete(
        int $id,
        int $negocioId,
        int $contaId,
        int $usuarioId
    ): bool {
        $stmt = $this->pdo->prepare(
            'DELETE FROM negocio_comentarios
             WHERE id = :id
               AND negocio_id = :negocio_id
               AND conta_id = :conta_id
               AND usuario_id = :usuario_id'
        );
        $stmt->execute([
            'id' => $id,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
            'usuario_id' => $usuarioId,
        ]);

        return $stmt->rowCount() > 0;
    }
}
