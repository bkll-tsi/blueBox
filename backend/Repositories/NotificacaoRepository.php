<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Notificacao;
use PDO;

/**
 * Única porta de SQL das notificações internas.
 *
 * Toda leitura e escrita é escopada por `usuario_id` + `conta_id`. O
 * repositório não abre transação: quem chama decide o momento do commit.
 */
final class NotificacaoRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * @return array<int, Notificacao>
     */
    public function listarRecentes(int $usuarioId, int $contaId, int $limite = 8): array
    {
        $limite = max(1, min(50, $limite));

        $stmt = $this->pdo->prepare(
            'SELECT n.id, n.conta_id, n.usuario_id, n.negocio_id, n.comentario_id,
                    n.tipo, n.titulo, n.mensagem, n.url, n.lida_em, n.criado_em
             FROM notificacoes n
             WHERE n.usuario_id = :usuario_id
               AND n.conta_id = :conta_id
             ORDER BY n.lida_em IS NOT NULL ASC, n.criado_em DESC, n.id DESC
             LIMIT :limite'
        );
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        $notificacoes = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $notificacoes[] = Notificacao::fromRow($row);
            }
        }

        return $notificacoes;
    }

    public function contarNaoLidas(int $usuarioId, int $contaId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM notificacoes
             WHERE usuario_id = :usuario_id
               AND conta_id = :conta_id
               AND lida_em IS NULL'
        );
        $stmt->execute([
            'usuario_id' => $usuarioId,
            'conta_id' => $contaId,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function criar(
        int $contaId,
        int $usuarioId,
        int $negocioId,
        ?int $comentarioId,
        string $tipo,
        string $titulo,
        string $mensagem,
        string $url
    ): bool {
        $stmt = $this->pdo->prepare(
            'INSERT INTO notificacoes
                (conta_id, usuario_id, negocio_id, comentario_id, tipo, titulo, mensagem, url, criado_em)
             VALUES
                (:conta_id, :usuario_id, :negocio_id, :comentario_id, :tipo, :titulo, :mensagem, :url, NOW())
             ON DUPLICATE KEY UPDATE
                titulo = VALUES(titulo),
                mensagem = VALUES(mensagem),
                url = VALUES(url),
                lida_em = NULL'
        );
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':comentario_id', $comentarioId, $comentarioId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':tipo', $tipo, PDO::PARAM_STR);
        $stmt->bindValue(':titulo', $titulo, PDO::PARAM_STR);
        $stmt->bindValue(':mensagem', $mensagem, PDO::PARAM_STR);
        $stmt->bindValue(':url', $url, PDO::PARAM_STR);

        return $stmt->execute();
    }

    public function marcarTodasLidas(int $usuarioId, int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE notificacoes
             SET lida_em = NOW()
             WHERE usuario_id = :usuario_id
               AND conta_id = :conta_id
               AND lida_em IS NULL'
        );

        return $stmt->execute([
            'usuario_id' => $usuarioId,
            'conta_id' => $contaId,
        ]);
    }
}
