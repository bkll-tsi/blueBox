<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\ComentarioNegocio;
use App\Services\CommentService;
use App\Support\Auth;
use App\Support\Flash;
use App\Support\Logger;

/**
 * Comentários da aba Histórico do negócio (TASK-12).
 *
 * O autor pode publicar, editar e excluir os próprios comentários. O histórico
 * do sistema não expõe rotas de escrita. Respostas JSON atendem ao editor da
 * aba; o fallback sem JavaScript usa POST + flash + redirect.
 */
final class CommentController
{
    private CommentService $service;

    public function __construct(?CommentService $service = null)
    {
        $this->service = $service ?? new CommentService();
    }

    public function store(Request $request, string $id): void
    {
        $negocioId = $this->id($id, CommentService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();

        $result = $this->service->criar(
            Auth::contaId(),
            $negocioId,
            $usuario,
            $request->input('conteudo')
        );

        $this->responder($request, $result, $negocioId, 201);
    }

    public function update(Request $request, string $id, string $comentarioId): void
    {
        $negocioId = $this->id($id, CommentService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $comentarioId = $this->id($comentarioId, CommentService::MSG_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();

        $result = $this->service->atualizar(
            $comentarioId,
            $negocioId,
            Auth::contaId(),
            $usuario,
            $request->input('conteudo')
        );

        $this->responder($request, $result, $negocioId, 200);
    }

    public function destroy(Request $request, string $id, string $comentarioId): void
    {
        $negocioId = $this->id($id, CommentService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $comentarioId = $this->id($comentarioId, CommentService::MSG_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();

        $result = $this->service->excluir(
            $comentarioId,
            $negocioId,
            Auth::contaId(),
            $usuario
        );

        $this->responder($request, $result, $negocioId, 200);
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>,comentario?:ComentarioNegocio} $result
     */
    private function responder(Request $request, array $result, int $negocioId, int $successStatus): never
    {
        if (($result['ok'] ?? false) === true) {
            $comentario = $result['comentario'] ?? null;

            if ($request->wantsJson()) {
                Response::json([
                    'ok' => true,
                    'data' => $comentario instanceof ComentarioNegocio ? $comentario->toArray() : [],
                    'message' => (string) $result['message'],
                    'csrf' => csrf_token(),
                ], $successStatus);
            }

            Flash::success((string) $result['message']);
            Response::redirect($this->destino($negocioId));
        }

        $code = (string) ($result['code'] ?? '');
        $status = $this->statusFor($code);

        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => strtoupper($code === '' ? 'ERROR' : $code),
                    'message' => (string) ($result['message'] ?? 'Não foi possível concluir a ação.'),
                    'fields' => $result['errors'] ?? [],
                ],
                'csrf' => csrf_token(),
            ], $status);
        }

        if (in_array($code, ['not_found', 'forbidden', 'erro'], true)) {
            abort($status, (string) ($result['message'] ?? 'Não foi possível concluir a ação.'));
        }

        Flash::error((string) ($result['message'] ?? 'Não foi possível concluir a ação.'));
        Response::redirect($this->destino($negocioId));
    }

    private function destino(int $negocioId): string
    {
        return '/funil/negocios/' . $negocioId . '?aba=historico#historico';
    }

    private function statusFor(string $code): int
    {
        return match ($code) {
            'not_found' => 404,
            'forbidden' => 403,
            'erro' => 500,
            default => 422,
        };
    }

    private function id(string $value, string $message): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($id === false) {
            Logger::security('ID inválido em rota de comentários.', [
                'valor' => mb_substr($value, 0, 40, 'UTF-8'),
            ]);

            abort(404, $message);
        }

        return (int) $id;
    }
}
