<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\ComentarioNegocio;
use App\Models\Usuario;
use App\Repositories\ComentarioRepository;
use App\Repositories\NegocioRepository;
use App\Support\CommentContent;
use App\Support\Logger;
use PDO;
use Throwable;

/**
 * Casos de uso dos comentários do negócio (TASK-12).
 *
 * Qualquer usuário autenticado da conta pode comentar. A edição e a exclusão
 * são restritas ao autor do comentário; o histórico do sistema permanece
 * imutável em `negocio_historico`.
 */
final class CommentService
{
    public const MSG_CONTEUDO = 'Escreva um comentário.';
    public const MSG_LONGO = 'Comentário muito longo.';
    public const MSG_CRIADO = 'Comentário publicado.';
    public const MSG_ATUALIZADO = 'Comentário atualizado.';
    public const MSG_EXCLUIDO = 'Comentário excluído.';
    public const MSG_NAO_ENCONTRADO = 'Comentário não encontrado.';
    public const MSG_NEGOCIO_NAO_ENCONTRADO = 'Negócio não encontrado.';
    public const MSG_VINCULO = 'Você só pode alterar comentários que publicou.';
    public const MSG_FALHA_CRIACAO = 'Não foi possível publicar o comentário. Tente novamente.';
    public const MSG_FALHA_EDICAO = 'Não foi possível atualizar o comentário. Tente novamente.';
    public const MSG_FALHA_EXCLUSAO = 'Não foi possível excluir o comentário. Tente novamente.';

    private const LIMITE_TEXTO = 2000;

    private PDO $pdo;

    private ComentarioRepository $comentarios;

    private NegocioRepository $negocios;

    private NotificacaoService $notificacoes;

    public function __construct(
        ?PDO $pdo = null,
        ?ComentarioRepository $comentarios = null,
        ?NegocioRepository $negocios = null,
        ?NotificacaoService $notificacoes = null
    ) {
        $this->pdo = $pdo ?? Database::pdo();
        $this->comentarios = $comentarios ?? new ComentarioRepository($this->pdo);
        $this->negocios = $negocios ?? new NegocioRepository($this->pdo);
        $this->notificacoes = $notificacoes ?? new NotificacaoService();
    }

    /**
     * @return array<int, ComentarioNegocio>
     */
    public function listar(int $negocioId, int $contaId): array
    {
        if ($negocioId <= 0 || $contaId <= 0) {
            return [];
        }

        return $this->comentarios->listByNegocio($negocioId, $contaId);
    }

    /**
     * Membros ativos da mesma equipe que podem ser mencionados.
     *
     * @return array<int, Usuario>
     */
    public function mencionaveis(int $contaId, int $usuarioAtualId): array
    {
        if ($contaId <= 0) {
            return [];
        }

        return array_values(array_filter(
            $this->negocios->responsaveisAtivos($contaId),
            static fn (Usuario $usuario): bool => $usuario->id !== $usuarioAtualId
        ));
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,comentario?:ComentarioNegocio}
     */
    public function criar(
        int $contaId,
        int $negocioId,
        Usuario $ator,
        mixed $conteudo
    ): array {
        if ($contaId <= 0 || $negocioId <= 0) {
            return $this->falha('not_found', self::MSG_NEGOCIO_NAO_ENCONTRADO);
        }

        $negocio = $this->negocios->find($negocioId, $contaId, false, false);

        if ($negocio === null) {
            return $this->falha('not_found', self::MSG_NEGOCIO_NAO_ENCONTRADO);
        }

        [$html, $errors] = $this->prepararConteudo($conteudo);

        if ($errors !== []) {
            return $this->falha('validacao', (string) reset($errors), $errors);
        }

        $comentario = null;

        try {
            $comentario = $this->comentarios->create(
                $contaId,
                $negocioId,
                $ator->id,
                $html
            );
        } catch (Throwable $e) {
            Logger::app('Falha ao publicar comentário do negócio.', [
                'conta_id' => $contaId,
                'negocio_id' => $negocioId,
                'usuario_id' => $ator->id,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', self::MSG_FALHA_CRIACAO);
        }

        Logger::app('Comentário do negócio publicado.', [
            'comentario_id' => $comentario->id,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
            'usuario_id' => $ator->id,
        ]);

        $idsPermitidos = array_map(
            static fn (Usuario $usuario): int => $usuario->id,
            $this->mencionaveis($contaId, $ator->id)
        );

        $this->notificacoes->notificarMencoes($comentario, $negocio, $ator, $idsPermitidos);

        return [
            'ok' => true,
            'code' => 'criado',
            'message' => self::MSG_CRIADO,
            'errors' => [],
            'comentario' => $comentario,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,comentario?:ComentarioNegocio}
     */
    public function atualizar(
        int $comentarioId,
        int $negocioId,
        int $contaId,
        Usuario $ator,
        mixed $conteudo
    ): array {
        $comentario = $this->comentarios->find($comentarioId, $negocioId, $contaId);

        if ($comentario === null) {
            return $this->falha('not_found', self::MSG_NAO_ENCONTRADO);
        }

        if (!$comentario->podeEditar($ator)) {
            return $this->falha('forbidden', self::MSG_VINCULO);
        }

        [$html, $errors] = $this->prepararConteudo($conteudo);

        if ($errors !== []) {
            return $this->falha('validacao', (string) reset($errors), $errors);
        }

        try {
            $this->comentarios->update($comentarioId, $negocioId, $contaId, $ator->id, $html);
            $atualizado = $this->comentarios->find($comentarioId, $negocioId, $contaId);

            if ($atualizado === null) {
                return $this->falha('not_found', self::MSG_NAO_ENCONTRADO);
            }
        } catch (Throwable $e) {
            Logger::app('Falha ao atualizar comentário do negócio.', [
                'comentario_id' => $comentarioId,
                'negocio_id' => $negocioId,
                'conta_id' => $contaId,
                'usuario_id' => $ator->id,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', self::MSG_FALHA_EDICAO);
        }

        Logger::app('Comentário do negócio atualizado.', [
            'comentario_id' => $comentarioId,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
            'usuario_id' => $ator->id,
        ]);

        $negocio = $this->negocios->find($negocioId, $contaId, false, false);

        if ($negocio !== null) {
            $idsPermitidos = array_map(
                static fn (Usuario $usuario): int => $usuario->id,
                $this->mencionaveis($contaId, $ator->id)
            );

            $this->notificacoes->notificarMencoes($atualizado, $negocio, $ator, $idsPermitidos);
        }

        return [
            'ok' => true,
            'code' => 'atualizado',
            'message' => self::MSG_ATUALIZADO,
            'errors' => [],
            'comentario' => $atualizado,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>}
     */
    public function excluir(
        int $comentarioId,
        int $negocioId,
        int $contaId,
        Usuario $ator
    ): array {
        $comentario = $this->comentarios->find($comentarioId, $negocioId, $contaId);

        if ($comentario === null) {
            return $this->falha('not_found', self::MSG_NAO_ENCONTRADO);
        }

        if (!$comentario->podeEditar($ator)) {
            return $this->falha('forbidden', self::MSG_VINCULO);
        }

        try {
            if (!$this->comentarios->delete($comentarioId, $negocioId, $contaId, $ator->id)) {
                return $this->falha('not_found', self::MSG_NAO_ENCONTRADO);
            }
        } catch (Throwable $e) {
            Logger::app('Falha ao excluir comentário do negócio.', [
                'comentario_id' => $comentarioId,
                'negocio_id' => $negocioId,
                'conta_id' => $contaId,
                'usuario_id' => $ator->id,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', self::MSG_FALHA_EXCLUSAO);
        }

        Logger::app('Comentário do negócio excluído.', [
            'comentario_id' => $comentarioId,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
            'usuario_id' => $ator->id,
        ]);

        return [
            'ok' => true,
            'code' => 'excluido',
            'message' => self::MSG_EXCLUIDO,
            'errors' => [],
        ];
    }

    /**
     * @return array{0:string,1:array<string,string>}
     */
    private function prepararConteudo(mixed $conteudo): array
    {
        $html = CommentContent::sanitize($conteudo);
        $texto = CommentContent::plainText($html);

        if ($texto === '') {
            return ['', ['conteudo' => self::MSG_CONTEUDO]];
        }

        if (mb_strlen($texto, 'UTF-8') > self::LIMITE_TEXTO) {
            return ['', ['conteudo' => self::MSG_LONGO]];
        }

        return [$html, []];
    }

    /**
     * @param array<string, string> $errors
     * @return array{ok:false,code:string,message:string,errors:array<string,string>}
     */
    private function falha(string $code, string $message, array $errors = []): array
    {
        return [
            'ok' => false,
            'code' => $code,
            'message' => $message,
            'errors' => $errors,
        ];
    }
}
