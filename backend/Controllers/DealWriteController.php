<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\DealService;
use App\Services\PermissionService;
use App\Support\Auth;
use App\Support\DealPresenter;
use App\Support\Flash;

/**
 * Escritas do negócio: criar, editar, excluir e mover etapa.
 *
 * O controller autoriza o ator com a matriz do PermissionService e delega a
 * transação/histórico ao DealService. Respostas JSON são usadas pelo funil;
 * formulários sem JavaScript recebem 302 + flash.
 */
final class DealWriteController
{
    private DealService $service;

    private FunnelController $funnel;

    public function __construct(?DealService $service = null, ?FunnelController $funnel = null)
    {
        $this->service = $service ?? new DealService();
        $this->funnel = $funnel ?? new FunnelController($this->service);
    }

    public function store(Request $request): void
    {
        $usuario = Auth::requireUser();

        if (!PermissionService::can($usuario, 'negocio.criar')) {
            $this->forbidden($request);
        }

        $result = $this->service->criar(
            Auth::contaId(),
            Auth::id(),
            $usuario->isAdmin(),
            $this->text($request->input('titulo')),
            $request->input('cliente_id'),
            $request->input('responsavel_id'),
            $request->input('servico_id'),
            $request->input('etapa'),
            $request->input('origem'),
            $request->input('previsao_fechamento'),
            $request->input('valor'),
            $request->input('condicao_pagamento'),
            $request->input('concorrente')
        );

        if (($result['ok'] ?? false) === true) {
            $negocio = $result['negocio'] ?? null;
            $data = $negocio !== null ? DealPresenter::present($negocio, $usuario->isAdmin()) : [];

            if ($request->wantsJson()) {
                $this->jsonSuccess((string) $result['message'], $data, 201);
            }

            Flash::success((string) $result['message']);
            Response::redirect('/funil');
        }

        $this->respondError($request, $result, null);
    }

    public function update(Request $request, string $id): void
    {
        $negocioId = $this->id($id);

        if ($negocioId === 0) {
            $this->notFound($request);
        }

        $usuario = Auth::requireUser();
        $podeEditar = PermissionService::can($usuario, 'negocio.editar');

        if (!$podeEditar) {
            $this->forbidden($request);
        }

        $result = $this->service->atualizar(
            $negocioId,
            Auth::contaId(),
            Auth::id(),
            $usuario->isAdmin(),
            $podeEditar,
            $this->text($request->input('titulo')),
            $request->input('cliente_id'),
            $request->input('responsavel_id'),
            $request->input('servico_id'),
            $request->input('etapa'),
            $request->input('origem'),
            $request->input('previsao_fechamento'),
            $request->input('valor'),
            $request->input('condicao_pagamento'),
            $request->input('concorrente')
        );

        if (($result['ok'] ?? false) === true) {
            $negocio = $result['negocio'] ?? null;
            $data = $negocio !== null ? DealPresenter::present($negocio, $usuario->isAdmin()) : [];

            if ($request->wantsJson()) {
                $this->jsonSuccess(
                    (string) $result['message'],
                    $data,
                    200,
                    isset($result['aviso']) ? (string) $result['aviso'] : null
                );
            }

            Flash::success((string) $result['message']);

            if (isset($result['aviso'])) {
                Flash::warning((string) $result['aviso']);
            }

            Response::redirect('/funil');
        }

        $this->respondError($request, $result, $negocioId);
    }

    public function destroy(Request $request, string $id): void
    {
        $negocioId = $this->id($id);

        if ($negocioId === 0) {
            $this->notFound($request);
        }

        $usuario = Auth::requireUser();
        $podeExcluir = PermissionService::can($usuario, 'negocio.excluir');

        if (!$podeExcluir) {
            $this->forbidden($request);
        }

        $result = $this->service->excluir(
            $negocioId,
            Auth::contaId(),
            Auth::id(),
            $podeExcluir
        );

        if (($result['ok'] ?? false) === true) {
            if ($request->wantsJson()) {
                $this->jsonSuccess((string) $result['message']);
            }

            Flash::success((string) $result['message']);
            Response::redirect('/funil');
        }

        $this->respondError($request, $result, null);
    }

    public function moveStage(Request $request, string $id): void
    {
        $negocioId = $this->id($id);

        if ($negocioId === 0) {
            $this->notFound($request);
        }

        $usuario = Auth::requireUser();

        if (!PermissionService::can($usuario, 'negocio.mover')) {
            $this->forbidden($request);
        }

        $result = $this->service->moverEtapa(
            $negocioId,
            Auth::contaId(),
            $request->input('etapa')
        );

        if (($result['ok'] ?? false) === true) {
            $negocio = $result['negocio'] ?? null;

            if ($request->wantsJson()) {
                Response::json([
                    'ok' => true,
                    'data' => [
                        'id' => $negocio?->id ?? $negocioId,
                        'etapa' => $negocio?->etapa->value,
                        'dias_etapa' => (int) ($result['dias_etapa'] ?? 0),
                    ],
                    'message' => (string) $result['message'],
                    'csrf' => csrf_token(),
                ]);
            }

            Flash::success((string) $result['message']);
            Response::redirect('/funil');
        }

        if ($request->wantsJson()) {
            $this->jsonError($result, $this->statusFor((string) $result['code']));
        }

        if ((string) $result['code'] === 'not_found') {
            abort(404, (string) $result['message']);
        }

        if ((string) $result['code'] === 'terminal') {
            abort(409, (string) $result['message']);
        }

        if ((string) $result['code'] === 'erro') {
            abort(500, (string) $result['message']);
        }

        Flash::error((string) $result['message']);
        Response::redirect('/funil');
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>} $result
     */
    private function respondError(Request $request, array $result, ?int $editandoId): never
    {
        $code = (string) ($result['code'] ?? 'erro');
        $message = (string) ($result['message'] ?? 'Não foi possível concluir a ação.');
        $status = $this->statusFor($code);

        if ($request->wantsJson()) {
            $this->jsonError($result, $status);
        }

        if ($code === 'forbidden') {
            abort(403, $message);
        }

        if ($code === 'not_found') {
            abort(404, $message);
        }

        if ($code === 'terminal') {
            abort(409, $message);
        }

        if ($code === 'erro') {
            abort(500, $message);
        }

        $errors = is_array($result['errors'] ?? null) ? $result['errors'] : [];

        if ($errors === []) {
            $errors['geral'] = $message;
        }

        $admin = Auth::isAdmin();
        $old = $this->funnel->oldFromRequest($request, $admin);

        $this->funnel->render(
            $request,
            $errors,
            $old,
            $editandoId,
            $status,
            $editandoId === null
        );

        exit;
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>} $result
     */
    private function jsonError(array $result, int $status): never
    {
        Response::json([
            'ok' => false,
            'error' => [
                'code' => strtoupper((string) ($result['code'] ?? 'ERROR')),
                'message' => (string) ($result['message'] ?? 'Não foi possível concluir a ação.'),
                'fields' => is_array($result['errors'] ?? null) ? $result['errors'] : [],
            ],
            'csrf' => csrf_token(),
        ], $status);
    }

    /** @param array<string, mixed> $data */
    private function jsonSuccess(string $message, array $data = [], int $status = 200, ?string $aviso = null): never
    {
        $payload = [
            'ok' => true,
            'data' => $data,
            'message' => $message,
            'csrf' => csrf_token(),
        ];

        if ($aviso !== null && $aviso !== '') {
            $payload['warning'] = $aviso;
        }

        Response::json($payload, $status);
    }

    private function statusFor(string $code): int
    {
        return match ($code) {
            'not_found' => 404,
            'forbidden' => 403,
            'terminal' => 409,
            'erro' => 500,
            default => 422,
        };
    }

    private function notFound(Request $request): never
    {
        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => DealService::MSG_NAO_ENCONTRADO,
                    'fields' => [],
                ],
                'csrf' => csrf_token(),
            ], 404);
        }

        abort(404, DealService::MSG_NAO_ENCONTRADO);
    }

    private function forbidden(Request $request): never
    {
        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => PermissionService::MSG_NEGADA,
                    'fields' => [],
                ],
                'csrf' => csrf_token(),
            ], 403);
        }

        abort(403, PermissionService::MSG_NEGADA);
    }

    private function id(string $value): int
    {
        return preg_match('/^\d+$/', $value) === 1 ? (int) $value : 0;
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
