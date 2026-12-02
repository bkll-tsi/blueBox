<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Tarefa;
use App\Models\Usuario;
use App\Services\PermissionService;
use App\Services\TaskService;
use App\Support\Auth;
use App\Support\Flash;
use App\Support\Logger;

/**
 * Tarefas do negócio (TASK-13).
 *
 * O índice entrega o fragmento HTML carregado pelo encaixe `#deal-tasks`.
 * As escritas funcionam por POST tradicional (fallback sem JS) e por JSON.
 * Toda operação é escopada pela conta autenticada e pelo negócio da URL.
 */
final class TaskController
{
    private TaskService $service;

    public function __construct(?TaskService $service = null)
    {
        $this->service = $service ?? new TaskService();
    }

    public function index(Request $request, string $id): void
    {
        $negocioId = $this->id($id, TaskService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();
        $contaId = Auth::contaId();

        if (!$this->service->negocioPertenceConta($negocioId, $contaId)) {
            abort(404, TaskService::MSG_NEGOCIO_NAO_ENCONTRADO);
        }

        $lista = $this->service->listar($negocioId, $contaId);
        $responsaveis = $this->opcoes($contaId, $usuario);
        $admin = $usuario->isAdmin();
        $podeCriar = PermissionService::can($usuario, 'tarefa.criar');

        $nova = $podeCriar && $this->boolQuery($request, 'nova');
        $editando = null;
        $confirmando = null;

        $editarId = $this->intQuery($request, 'editar');
        if ($editarId > 0) {
            $editando = $this->service->buscar($editarId, $negocioId, $contaId);

            if ($editando === null) {
                abort(404, TaskService::MSG_NAO_ENCONTRADO);
            }

            if (!$admin && $editando->criadoPor !== $usuario->id) {
                abort(403, TaskService::MSG_VINCULO);
            }
        }

        $excluirId = $this->intQuery($request, 'excluir');
        if ($excluirId > 0) {
            $confirmando = $this->service->buscar($excluirId, $negocioId, $contaId);

            if ($confirmando === null) {
                abort(404, TaskService::MSG_NAO_ENCONTRADO);
            }

            if (!$admin && $confirmando->criadoPor !== $usuario->id) {
                abort(403, TaskService::MSG_VINCULO);
            }
        }

        $tasksUrl = url('/funil/negocios/' . $negocioId . '/tarefas');

        ob_start();
        require BASE_PATH . '/frontend/components/deal/sections/tasks.php';
        $html = (string) ob_get_clean();

        Response::html($html, 200);
    }

    public function store(Request $request, string $id): void
    {
        $negocioId = $this->id($id, TaskService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();

        $result = $this->service->criar(
            Auth::contaId(),
            $negocioId,
            $usuario,
            $request->input('titulo'),
            $request->input('descricao'),
            $request->input('prazo'),
            $request->input('responsavel_id'),
            $request->input('status', Tarefa::STATUS_PENDENTE)
        );

        $this->responder($request, $result, $negocioId);
    }

    public function update(Request $request, string $id, string $tarefaId): void
    {
        $negocioId = $this->id($id, TaskService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $tarefaId = $this->id($tarefaId, TaskService::MSG_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();
        $contaId = Auth::contaId();
        $acao = $this->text($request->input('acao', 'editar'));

        $result = match ($acao) {
            'concluir' => $this->service->concluir($tarefaId, $negocioId, $contaId, $usuario),
            'reabrir' => $this->service->reabrir($tarefaId, $negocioId, $contaId, $usuario),
            'cancelar' => $this->service->cancelar($tarefaId, $negocioId, $contaId, $usuario),
            default => $this->service->atualizar(
                $tarefaId,
                $negocioId,
                $contaId,
                $usuario,
                $request->input('titulo'),
                $request->input('descricao'),
                $request->input('prazo'),
                $request->input('responsavel_id'),
                $request->input('status')
            ),
        };

        $this->responder($request, $result, $negocioId);
    }

    public function destroy(Request $request, string $id, string $tarefaId): void
    {
        $negocioId = $this->id($id, TaskService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $tarefaId = $this->id($tarefaId, TaskService::MSG_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();

        $result = $this->service->excluir($tarefaId, $negocioId, Auth::contaId(), $usuario);

        $this->responder($request, $result, $negocioId);
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>,tarefa?:Tarefa} $result
     */
    private function responder(Request $request, array $result, int $negocioId): never
    {
        if (($result['ok'] ?? false) === true) {
            $tarefa = $result['tarefa'] ?? null;

            if ($request->wantsJson()) {
                $this->jsonSuccess(
                    (string) $result['message'],
                    $tarefa instanceof Tarefa ? $tarefa->toArray() : []
                );
            }

            Flash::success((string) $result['message']);
            Response::redirect($this->destino($negocioId));
        }

        if ($request->wantsJson()) {
            $this->jsonError($result, $this->statusFor((string) ($result['code'] ?? '')));
        }

        Flash::error((string) ($result['message'] ?? 'Não foi possível concluir a ação.'));
        Response::redirect($this->destino($negocioId));
    }

    private function destino(int $negocioId): string
    {
        return '/funil/negocios/' . $negocioId . '?aba=resumo#resumo';
    }

    /**
     * @return array<int, Usuario>
     */
    private function opcoes(int $contaId, Usuario $usuario): array
    {
        $usuarios = $this->service->opcoes($contaId);

        if ($usuario->isAdmin()) {
            return $usuarios;
        }

        return array_values(array_filter(
            $usuarios,
            static fn (Usuario $candidato): bool => $candidato->id === $usuario->id
        ));
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>,tarefa?:Tarefa} $result
     */
    private function jsonError(array $result, int $status): never
    {
        Response::json([
            'ok' => false,
            'error' => [
                'code' => strtoupper((string) ($result['code'] ?? 'ERROR')),
                'message' => (string) ($result['message'] ?? 'Não foi possível concluir a ação.'),
                'fields' => $result['errors'] ?? [],
            ],
            'csrf' => csrf_token(),
        ], $status);
    }

    /** @param array<string, mixed> $data */
    private function jsonSuccess(string $message, array $data = []): never
    {
        Response::json([
            'ok' => true,
            'data' => $data,
            'message' => $message,
            'csrf' => csrf_token(),
        ]);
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
            Logger::security('ID inválido em rota de tarefas.', [
                'valor' => mb_substr($value, 0, 40, 'UTF-8'),
            ]);

            abort(404, $message);
        }

        return (int) $id;
    }

    private function boolQuery(Request $request, string $key): bool
    {
        $valor = $request->query($key);

        if (is_bool($valor)) {
            return $valor;
        }

        return is_string($valor)
            && in_array(mb_strtolower(trim($valor), 'UTF-8'), ['1', 'true', 'on', 'sim'], true);
    }

    private function intQuery(Request $request, string $key): int
    {
        $valor = $request->query($key);

        return is_string($valor) && filter_var($valor, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]) !== false
            ? (int) $valor
            : 0;
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? mb_strtolower(trim($value), 'UTF-8') : '';
    }
}
