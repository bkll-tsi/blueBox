<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\MotivoPerda;
use App\Models\Negocio;
use App\Repositories\NegocioRepository;
use App\Services\DealOutcomeService;
use App\Services\LossReasonService;
use App\Services\PermissionService;
use App\Support\Auth;
use App\Support\Flash;

/**
 * Ganho, perda e barra de ações do Resumo do negócio (TASK-18).
 *
 * O fragmento `#deal-actions` só é entregue para quem possui
 * `negocio.fechar`; sem permissão nem o HTML dos botões nem os POSTs ficam
 * disponíveis. As duas ações nunca usam GET.
 */
final class DealOutcomeController
{
    private DealOutcomeService $service;

    private NegocioRepository $negocios;

    private LossReasonService $motivos;

    public function __construct(
        ?DealOutcomeService $service = null,
        ?NegocioRepository $negocios = null,
        ?LossReasonService $motivos = null
    ) {
        $this->service = $service ?? new DealOutcomeService();
        $this->negocios = $negocios ?? new NegocioRepository();
        $this->motivos = $motivos ?? new LossReasonService();
    }

    public function actions(Request $request, string $id): void
    {
        $negocioId = $this->id($id);
        $usuario = Auth::requireUser();

        if (!PermissionService::can($usuario, 'negocio.fechar')) {
            abort(403, DealOutcomeService::MSG_PERMISSAO);
        }

        // A projeção com valor é usada apenas para decidir se o ganho está
        // liberado. O valor só é impresso para administrador.
        $negocio = $this->negocios->find($negocioId, Auth::contaId(), false, true);

        if ($negocio === null) {
            abort(404, DealOutcomeService::MSG_NAO_ENCONTRADO);
        }

        $admin = $usuario->isAdmin();
        $podeFechar = PermissionService::can($usuario, 'negocio.fechar');
        $actionsUrl = url('/funil/negocios/' . $negocioId . '/acoes');
        $detailUrl = url('/funil/negocios/' . $negocioId . '?aba=resumo#resumo');
        $motivosPerda = $this->motivos->listar(Auth::contaId());

        ob_start();
        require BASE_PATH . '/frontend/components/deal/sections/actions.php';
        $html = (string) ob_get_clean();

        Response::html($html, 200);
    }

    public function win(Request $request, string $id): void
    {
        $negocioId = $this->id($id);
        $usuario = Auth::requireUser();

        if (!PermissionService::can($usuario, 'negocio.fechar')) {
            $this->forbidden($request);
        }

        $result = $this->service->ganhar(
            $negocioId,
            Auth::contaId(),
            $usuario->id,
            true
        );

        $this->responder($request, $result, $negocioId);
    }

    public function lose(Request $request, string $id): void
    {
        $negocioId = $this->id($id);
        $usuario = Auth::requireUser();

        if (!PermissionService::can($usuario, 'negocio.fechar')) {
            $this->forbidden($request);
        }

        $result = $this->service->perder(
            $negocioId,
            Auth::contaId(),
            $usuario->id,
            true,
            $request->input('motivo_perda'),
            $request->input('concorrente')
        );

        $this->responder($request, $result, $negocioId);
    }

    public function storeReason(Request $request, string $id): void
    {
        $negocioId = $this->id($id);
        $usuario = Auth::requireUser();

        if (!PermissionService::can($usuario, 'negocio.fechar')) {
            $this->forbidden($request);
        }

        $result = $this->motivos->criar(
            Auth::contaId(),
            $usuario->id,
            true,
            $request->input('titulo')
        );

        if (($result['ok'] ?? false) === true) {
            $motivo = $result['motivo'] ?? null;
            $data = $motivo instanceof MotivoPerda ? $motivo->toArray() : [];

            if ($motivo instanceof MotivoPerda && $motivo->id !== null) {
                $data['delete_url'] = url('/funil/negocios/' . $negocioId . '/motivos/' . $motivo->id . '/excluir');
            }

            if ($request->wantsJson()) {
                Response::json([
                    'ok' => true,
                    'data' => $data,
                    'message' => (string) $result['message'],
                    'csrf' => csrf_token(),
                ]);
            }

            Flash::success((string) $result['message']);
            Response::redirect('/funil/negocios/' . $negocioId . '?aba=resumo#resumo');
        }

        $this->responderMotivo($request, $result, $negocioId);
    }

    public function destroyReason(Request $request, string $id, string $motivoId): void
    {
        $negocioId = $this->id($id);
        $motivo = $this->positiveId($motivoId, LossReasonService::MSG_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();

        if (!PermissionService::can($usuario, 'negocio.fechar')) {
            $this->forbidden($request);
        }

        $result = $this->motivos->excluir($motivo, Auth::contaId(), true);

        if (($result['ok'] ?? false) === true) {
            if ($request->wantsJson()) {
                Response::json([
                    'ok' => true,
                    'data' => ['id' => $motivo],
                    'message' => (string) $result['message'],
                    'csrf' => csrf_token(),
                ]);
            }

            Flash::success((string) $result['message']);
            Response::redirect('/funil/negocios/' . $negocioId . '?aba=resumo#resumo');
        }

        $this->responderMotivo($request, $result, $negocioId);
    }

    public function destroyReasons(Request $request, string $id): void
    {
        $negocioId = $this->id($id);
        $usuario = Auth::requireUser();

        if (!PermissionService::can($usuario, 'negocio.fechar')) {
            $this->forbidden($request);
        }

        $ids = $request->input('motivos', []);
        $result = $this->motivos->excluirVarios(
            is_array($ids) ? $ids : [],
            Auth::contaId(),
            true
        );

        if (($result['ok'] ?? false) === true) {
            if ($request->wantsJson()) {
                Response::json([
                    'ok' => true,
                    'data' => ['ids' => is_array($result['ids'] ?? null) ? $result['ids'] : []],
                    'message' => (string) $result['message'],
                    'csrf' => csrf_token(),
                ]);
            }

            Flash::success((string) $result['message']);
            Response::redirect('/funil/negocios/' . $negocioId . '?aba=resumo#resumo');
        }

        $this->responderMotivo($request, $result, $negocioId);
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>} $result
     */
    private function responderMotivo(Request $request, array $result, int $negocioId): never
    {
        $code = (string) ($result['code'] ?? 'erro');
        $message = (string) ($result['message'] ?? 'Não foi possível concluir a ação.');
        $status = $this->statusFor($code);

        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => strtoupper($code),
                    'message' => $message,
                    'fields' => is_array($result['errors'] ?? null) ? $result['errors'] : [],
                ],
                'csrf' => csrf_token(),
            ], $status);
        }

        if ($code === 'forbidden') {
            abort(403, $message);
        }

        if ($code === 'not_found') {
            abort(404, $message);
        }

        Flash::error($message);
        Response::redirect('/funil/negocios/' . $negocioId . '?aba=resumo#resumo');
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>,negocio?:Negocio,execucao_id?:int|null} $result
     */
    private function responder(Request $request, array $result, int $negocioId): never
    {
        $code = (string) ($result['code'] ?? 'erro');
        $message = (string) ($result['message'] ?? 'Não foi possível concluir a ação.');
        $negocio = $result['negocio'] ?? null;

        if (($result['ok'] ?? false) === true) {
            $data = [
                'id' => $negocio instanceof Negocio ? $negocio->id : $negocioId,
                'status' => $negocio instanceof Negocio ? $negocio->status : '',
            ];

            if (isset($result['execucao_id']) && $result['execucao_id'] !== null) {
                $data['execucao_id'] = (int) $result['execucao_id'];
            }

            Flash::success($message);

            if ($request->wantsJson()) {
                Response::json([
                    'ok' => true,
                    'data' => $data,
                    'message' => $message,
                    'csrf' => csrf_token(),
                ]);
            }

            Response::redirect('/funil');
        }

        $status = $this->statusFor($code);

        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => strtoupper($code),
                    'message' => $message,
                    'fields' => is_array($result['errors'] ?? null) ? $result['errors'] : [],
                ],
                'csrf' => csrf_token(),
            ], $status);
        }

        if ($code === 'forbidden') {
            abort(403, $message);
        }

        if ($code === 'not_found') {
            abort(404, $message);
        }

        abort($status, $message);
    }

    private function statusFor(string $code): int
    {
        return match ($code) {
            'not_found' => 404,
            'forbidden' => 403,
            'terminal', 'etapa', 'valor' => 409,
            'erro' => 500,
            default => 422,
        };
    }

    private function forbidden(Request $request): never
    {
        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => DealOutcomeService::MSG_PERMISSAO,
                    'fields' => [],
                ],
                'csrf' => csrf_token(),
            ], 403);
        }

        abort(403, DealOutcomeService::MSG_PERMISSAO);
    }

    private function id(string $value): int
    {
        if (preg_match('/^[1-9]\d*$/', $value) !== 1) {
            abort(404, DealOutcomeService::MSG_NAO_ENCONTRADO);
        }

        return (int) $value;
    }

    private function positiveId(string $value, string $message): int
    {
        if (preg_match('/^[1-9]\d*$/', $value) !== 1) {
            abort(404, $message);
        }

        return (int) $value;
    }
}
