<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ComentarioNegocio;
use App\Models\Negocio;
use App\Models\Usuario;
use App\Repositories\NotificacaoRepository;
use App\Support\CommentContent;
use App\Support\Logger;
use Throwable;

/**
 * Notificações internas do usuário.
 *
 * A criação de menções nunca interrompe a publicação do comentário: falhas de
 * notificação são registradas em log e o comentário permanece salvo.
 */
final class NotificacaoService
{
    private NotificacaoRepository $notificacoes;

    public function __construct(?NotificacaoRepository $notificacoes = null)
    {
        $this->notificacoes = $notificacoes ?? new NotificacaoRepository();
    }

    /**
     * @return array<int, \App\Models\Notificacao>
     */
    public function recentes(int $usuarioId, int $contaId, int $limite = 8): array
    {
        if ($usuarioId <= 0 || $contaId <= 0) {
            return [];
        }

        try {
            return $this->notificacoes->listarRecentes($usuarioId, $contaId, $limite);
        } catch (Throwable $e) {
            Logger::app('Falha ao carregar notificações.', [
                'usuario_id' => $usuarioId,
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return [];
        }
    }

    public function contarNaoLidas(int $usuarioId, int $contaId): int
    {
        if ($usuarioId <= 0 || $contaId <= 0) {
            return 0;
        }

        try {
            return $this->notificacoes->contarNaoLidas($usuarioId, $contaId);
        } catch (Throwable $e) {
            Logger::app('Falha ao contar notificações não lidas.', [
                'usuario_id' => $usuarioId,
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return 0;
        }
    }

    public function marcarTodasLidas(int $usuarioId, int $contaId): bool
    {
        if ($usuarioId <= 0 || $contaId <= 0) {
            return false;
        }

        try {
            return $this->notificacoes->marcarTodasLidas($usuarioId, $contaId);
        } catch (Throwable $e) {
            Logger::app('Falha ao marcar notificações como lidas.', [
                'usuario_id' => $usuarioId,
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Notifica cada membro permitido que foi mencionado no comentário.
     *
     * @param array<int, int> $idsPermitidos IDs de membros ativos da mesma conta
     */
    public function notificarMencoes(
        ComentarioNegocio $comentario,
        Negocio $negocio,
        Usuario $autor,
        array $idsPermitidos
    ): int {
        $mencionados = CommentContent::mentionedUserIds($comentario->conteudo);

        if ($mencionados === [] || $idsPermitidos === []) {
            return 0;
        }

        $permitidos = array_fill_keys(array_map('intval', $idsPermitidos), true);
        $tituloNegocio = trim($negocio->titulo);
        $tituloNegocio = $tituloNegocio !== '' ? $tituloNegocio : 'Negócio';
        $tituloNegocio = mb_strlen($tituloNegocio, 'UTF-8') > 80
            ? mb_substr($tituloNegocio, 0, 80, 'UTF-8') . '…'
            : $tituloNegocio;
        $autorNome = trim($autor->nome . ' ' . $autor->sobrenome);
        $autorNome = $autorNome !== '' ? $autorNome : 'Um membro da equipe';
        $url = url('/funil?negocio=' . $negocio->id . '&aba=historico');
        $criadas = 0;

        foreach ($mencionados as $usuarioId) {
            if ($usuarioId === $autor->id || !isset($permitidos[$usuarioId])) {
                continue;
            }

            try {
                $this->notificacoes->criar(
                    $negocio->contaId,
                    $usuarioId,
                    $negocio->id,
                    $comentario->id,
                    'mencao',
                    'Você foi mencionado em um comentário',
                    $autorNome . ' mencionou você em "' . $tituloNegocio . '".',
                    $url
                );
                $criadas++;
            } catch (Throwable $e) {
                Logger::app('Falha ao criar notificação de menção.', [
                    'comentario_id' => $comentario->id,
                    'negocio_id' => $negocio->id,
                    'conta_id' => $negocio->contaId,
                    'usuario_id' => $usuarioId,
                    'erro' => $e->getMessage(),
                ]);
            }
        }

        return $criadas;
    }
}
