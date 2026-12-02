<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Cliente;
use App\Services\ClientService;
use App\Support\Auth;
use App\Support\Flash;
use App\Support\Logger;
use App\Support\Navigation;

/**
 * Cadastro central de clientes.
 *
 * Leitura para administrador e colaborador; escrita somente para
 * administrador. Toda operação é escopada pela conta da sessão.
 */
final class ClientController
{
    private const FILTROS = ['busca', 'nome', 'email', 'telefone', 'cidade'];

    private ClientService $service;

    public function __construct(?ClientService $service = null)
    {
        $this->service = $service ?? new ClientService();
    }

    public function index(Request $request): void
    {
        $this->renderIndex($request);
    }

    public function store(Request $request): void
    {
        $this->assertAdmin($request);

        $result = $this->service->criar(
            Auth::contaId(),
            Auth::id(),
            $this->text($request->input('nome')),
            $this->textOrNull($request->input('email')),
            $this->textOrNull($request->input('telefone')),
            $this->textOrNull($request->input('documento')),
            $this->textOrNull($request->input('cidade')),
            $this->textOrNull($request->input('uf')),
            $this->textOrNull($request->input('observacoes'))
        );

        if (($result['ok'] ?? false) === true) {
            if ($request->wantsJson()) {
                $cliente = $result['cliente'] ?? null;
                $this->jsonSuccess(
                    (string) $result['message'],
                    $cliente instanceof Cliente ? $cliente->toArray() : []
                );
            }

            Flash::success((string) $result['message']);
            Response::redirect($this->listaUrl($request));
        }

        if ($request->wantsJson()) {
            $this->jsonError($result, $this->statusFor((string) $result['code']));
        }

        $this->renderIndex(
            $request,
            $this->errorsFor($result),
            $this->oldFromRequest($request),
            null,
            null,
            $this->statusFor((string) $result['code']),
            true
        );
    }

    public function update(Request $request, string $id): void
    {
        $this->assertAdmin($request);

        $cliente = $this->service->buscar((int) $id, Auth::contaId());

        if ($cliente === null) {
            $this->notFound($request);
        }

        $result = $this->service->atualizar(
            (int) $id,
            Auth::contaId(),
            $this->text($request->input('nome')),
            $this->textOrNull($request->input('email')),
            $this->textOrNull($request->input('telefone')),
            $this->textOrNull($request->input('documento')),
            $this->textOrNull($request->input('cidade')),
            $this->textOrNull($request->input('uf')),
            $this->textOrNull($request->input('observacoes'))
        );

        if (($result['ok'] ?? false) === true) {
            if ($request->wantsJson()) {
                $atualizado = $result['cliente'] ?? null;
                $this->jsonSuccess(
                    (string) $result['message'],
                    $atualizado instanceof Cliente ? $atualizado->toArray() : []
                );
            }

            Flash::success((string) $result['message']);
            Response::redirect($this->listaUrl($request));
        }

        if ((string) $result['code'] === 'not_found') {
            $this->notFound($request, (string) $result['message']);
        }

        if ($request->wantsJson()) {
            $this->jsonError($result, $this->statusFor((string) $result['code']));
        }

        $this->renderIndex(
            $request,
            $this->errorsFor($result),
            $this->oldFromRequest($request),
            $cliente,
            null,
            $this->statusFor((string) $result['code']),
            true
        );
    }

    public function destroy(Request $request, string $id): void
    {
        $this->assertAdmin($request);

        $result = $this->service->excluir((int) $id, Auth::contaId(), Auth::id());

        if (($result['ok'] ?? false) === true) {
            if ($request->wantsJson()) {
                $this->jsonSuccess((string) $result['message']);
            }

            Flash::success((string) $result['message']);
            Response::redirect($this->listaUrl($request));
        }

        if ((string) $result['code'] === 'not_found') {
            $this->notFound($request, (string) $result['message']);
        }

        if ($request->wantsJson()) {
            $this->jsonError($result, $this->statusFor((string) $result['code']));
        }

        if ((string) $result['code'] === 'negocios') {
            Flash::error($this->mensagemNegocios($result));
            $this->renderIndex($request, [], [], null, null, 409, false);

            return;
        }

        Flash::error((string) $result['message']);
        Response::redirect($this->listaUrl($request));
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, string> $old
     */
    private function renderIndex(
        Request $request,
        array $errors = [],
        array $old = [],
        ?Cliente $editando = null,
        ?Cliente $confirmando = null,
        int $status = 200,
        bool $abrirModal = false
    ): void {
        $contaId = Auth::contaId();
        $pagina = $this->pagina($request, $errors);
        $ordem = $this->ordem($request);
        $direcao = $this->direcao($request);
        $filtros = $this->filtros($request);

        $lista = $this->service->listar($contaId, $filtros, $pagina, $ordem, $direcao);

        if (Auth::isAdmin()) {
            if (!$abrirModal && $editando === null && $this->intQuery($request, 'editar') > 0) {
                $editando = $this->service->buscar($this->intQuery($request, 'editar'), $contaId);

                if ($editando === null) {
                    $this->notFound($request);
                }

                $abrirModal = true;
            }

            if ($confirmando === null && $this->intQuery($request, 'excluir') > 0) {
                $confirmando = $this->service->buscar($this->intQuery($request, 'excluir'), $contaId, true);

                if ($confirmando === null) {
                    $this->notFound($request);
                }
            }

            if ($request->query('novo') !== null) {
                $abrirModal = true;
            }
        }

        if ($status !== 200) {
            http_response_code($status);
        }

        View::render('app.clientes', [
            'pageTitle' => 'Clientes — Blue Box',
            'usuario' => Auth::requireUser(),
            'navItems' => Navigation::items(),
            'settingsItems' => Navigation::settings(),
            'clientes' => $lista['clientes'],
            'total' => $lista['total'],
            'pagina' => $lista['pagina'],
            'totalPaginas' => $lista['total_paginas'],
            'porPagina' => $lista['por_pagina'],
            'filtros' => $lista['filtros'],
            'ordem' => $lista['ordem'],
            'direcao' => $lista['direcao'],
            'queryFiltros' => $this->queryFiltros($lista['filtros'], $lista['ordem'], $lista['direcao'], $lista['pagina']),
            'errors' => $errors,
            'old' => $old,
            'editando' => $editando,
            'confirmando' => $confirmando,
            'abrirModal' => $abrirModal && $editando === null,
            'somenteLeitura' => !Auth::isAdmin(),
        ], 'app');
    }

    /**
     * @param array<string, string> $errors
     * @return array{busca:string,nome:string,email:string,telefone:string,cidade:string}
     */
    private function filtros(Request $request): array
    {
        $filtros = [];

        foreach (self::FILTROS as $campo) {
            $filtros[$campo] = $this->stringQuery($request, $campo);
        }

        return $filtros;
    }

    /**
     * @param array<string, string> $errors
     */
    private function pagina(Request $request, array &$errors): int
    {
        $raw = $this->stringQuery($request, 'pagina');

        if ($raw === '') {
            return 1;
        }

        if (preg_match('/^\d+$/', $raw) !== 1 || (int) $raw < 1) {
            $errors['pagina'] = 'Filtro inválido.';

            return 1;
        }

        return (int) $raw;
    }

    private function ordem(Request $request): string
    {
        $ordem = $this->stringQuery($request, 'ordem', 'nome');

        return in_array($ordem, ['nome', 'cidade', 'criado'], true) ? $ordem : 'nome';
    }

    private function direcao(Request $request): string
    {
        return strtolower($this->stringQuery($request, 'dir', 'asc')) === 'desc' ? 'desc' : 'asc';
    }

    /**
     * @param array{busca:string,nome:string,email:string,telefone:string,cidade:string} $filtros
     */
    private function queryFiltros(array $filtros, string $ordem, string $direcao, int $pagina): string
    {
        $query = array_filter($filtros, static fn (string $valor): bool => $valor !== '');

        if ($ordem !== 'nome') {
            $query['ordem'] = $ordem;
        }

        if ($direcao !== 'asc') {
            $query['dir'] = $direcao;
        }

        if ($pagina > 1) {
            $query['pagina'] = (string) $pagina;
        }

        return http_build_query($query);
    }

    /**
     * @return array<string, string>
     */
    private function oldFromRequest(Request $request): array
    {
        $old = [];

        foreach (['nome', 'email', 'telefone', 'documento', 'cidade', 'uf', 'observacoes'] as $campo) {
            $old[$campo] = $this->text($request->input($campo));
        }

        return $old;
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>} $result
     * @return array<string, string>
     */
    private function errorsFor(array $result): array
    {
        $errors = is_array($result['errors'] ?? null) ? $result['errors'] : [];

        if ($errors === [] && (string) ($result['code'] ?? '') !== 'validacao') {
            $errors['geral'] = (string) ($result['message'] ?? 'Não foi possível concluir a ação.');
        }

        return $errors;
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>,negocios?:int} $result
     */
    private function mensagemNegocios(array $result): string
    {
        $negocios = (int) ($result['negocios'] ?? 0);
        $mensagem = (string) ($result['message'] ?? ClientService::MSG_NEGOCIOS);

        if ($negocios < 1) {
            return $mensagem;
        }

        return $mensagem . ' (' . $negocios . ' '
            . ($negocios === 1 ? 'negócio vinculado' : 'negócios vinculados') . ')';
    }

    private function listaUrl(Request $request): string
    {
        $query = [];

        foreach (self::FILTROS as $campo) {
            $valor = $this->stringQuery($request, $campo);
            if ($valor !== '') {
                $query[$campo] = $valor;
            }
        }

        $ordem = $this->ordem($request);
        if ($ordem !== 'nome') {
            $query['ordem'] = $ordem;
        }

        $direcao = $this->direcao($request);
        if ($direcao !== 'asc') {
            $query['dir'] = $direcao;
        }

        $pagina = $this->intQuery($request, 'pagina');
        if ($pagina > 1) {
            $query['pagina'] = (string) $pagina;
        }

        return '/clientes' . ($query === [] ? '' : '?' . http_build_query($query));
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>,negocios?:int} $result
     */
    private function jsonError(array $result, int $status): never
    {
        $error = [
            'code' => strtoupper((string) ($result['code'] ?? 'ERROR')),
            'message' => (string) ($result['message'] ?? 'Não foi possível concluir a ação.'),
            'fields' => $result['errors'] ?? [],
        ];

        if (isset($result['negocios'])) {
            $error['data'] = ['negocios' => (int) $result['negocios']];
        }

        Response::json([
            'ok' => false,
            'error' => $error,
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
            'negocios' => 409,
            'erro' => 500,
            default => 422,
        };
    }

    private function notFound(Request $request, string $message = 'Cliente não encontrado.'): never
    {
        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => $message,
                    'fields' => [],
                ],
                'csrf' => csrf_token(),
            ], 404);
        }

        abort(404, $message);
    }

    private function assertAdmin(Request $request): void
    {
        if (Auth::isAdmin()) {
            return;
        }

        $usuario = Auth::user();

        Logger::security('Acesso negado à escrita de clientes.', [
            'usuario_id' => $usuario?->id ?? 0,
            'conta_id' => $usuario?->contaId ?? 0,
            'path' => $request->path(),
            'ip' => $request->ip(),
        ]);

        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'Apenas o administrador pode alterar clientes.',
                ],
            ], 403);
        }

        abort(403, 'Apenas o administrador pode alterar clientes.');
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private function textOrNull(mixed $value): ?string
    {
        $text = $this->text($value);

        return $text === '' ? null : $text;
    }

    private function stringQuery(Request $request, string $key, string $default = ''): string
    {
        $value = $request->query($key, $default);

        return is_string($value) ? trim($value) : $default;
    }

    private function intQuery(Request $request, string $key): int
    {
        $value = $this->stringQuery($request, $key);

        return preg_match('/^\d+$/', $value) === 1 ? (int) $value : 0;
    }
}
