<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Servico;
use App\Services\ServiceCatalogService;
use App\Support\Auth;
use App\Support\Flash;
use App\Support\Logger;
use App\Support\Navigation;

/**
 * Catálogo de serviços.
 *
 * Leitura para administrador e colaborador; escrita somente para
 * administrador. Toda operação é escopada pela conta da sessão. O colaborador
 * recebe a projeção sem valor de referência e o presenter por whitelist.
 */
final class ServiceCatalogController
{
    private const FILTROS = ['busca', 'status'];

    private ServiceCatalogService $service;

    public function __construct(?ServiceCatalogService $service = null)
    {
        $this->service = $service ?? new ServiceCatalogService();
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
            $this->textOrNull($request->input('descricao')),
            $request->input('valor_referencia'),
            $request->input('ativo')
        );

        if (($result['ok'] ?? false) === true) {
            if ($request->wantsJson()) {
                $servico = $result['servico'] ?? null;
                $this->jsonSuccess(
                    (string) $result['message'],
                    $servico instanceof Servico ? $servico->toArray(true) : []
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

        $servicoId = $this->id($id);

        if ($servicoId === 0) {
            $this->notFound($request);
        }

        $servico = $this->service->buscar($servicoId, Auth::contaId());

        if ($servico === null) {
            $this->notFound($request);
        }

        $result = $this->service->atualizar(
            $servicoId,
            Auth::contaId(),
            Auth::id(),
            $this->text($request->input('nome')),
            $this->textOrNull($request->input('descricao')),
            $request->input('valor_referencia'),
            $request->input('ativo')
        );

        if (($result['ok'] ?? false) === true) {
            if ($request->wantsJson()) {
                $atualizado = $result['servico'] ?? null;
                $this->jsonSuccess(
                    (string) $result['message'],
                    $atualizado instanceof Servico ? $atualizado->toArray(true) : []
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
            $servico,
            null,
            $this->statusFor((string) $result['code']),
            false
        );
    }

    public function destroy(Request $request, string $id): void
    {
        $this->assertAdmin($request);

        $servicoId = $this->id($id);

        if ($servicoId === 0) {
            $this->notFound($request);
        }

        $result = $this->service->excluir($servicoId, Auth::contaId(), Auth::id());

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
        ?Servico $editando = null,
        ?Servico $confirmando = null,
        int $status = 200,
        bool $abrirModal = false
    ): void {
        $contaId = Auth::contaId();
        $admin = Auth::isAdmin();
        $pagina = $this->pagina($request, $errors);
        $ordem = $this->ordem($request);
        $direcao = $this->direcao($request);
        $filtros = $this->filtros($request);

        $lista = $this->service->listar($contaId, $admin, $filtros, $pagina, $ordem, $direcao);

        if ($admin) {
            if (!$abrirModal && $editando === null && $this->intQuery($request, 'editar') > 0) {
                $editando = $this->service->buscar($this->intQuery($request, 'editar'), $contaId);

                if ($editando === null) {
                    $this->notFound($request);
                }
            }

            if ($confirmando === null && $this->intQuery($request, 'excluir') > 0) {
                $confirmando = $this->service->buscar($this->intQuery($request, 'excluir'), $contaId);

                if ($confirmando === null) {
                    $this->notFound($request);
                }
            }

            if ($request->query('novo') !== null) {
                $abrirModal = true;
            }
        }

        $servicos = array_map(
            static fn (Servico $servico): array => $servico->toArray($admin),
            $lista['servicos']
        );

        if ($request->wantsJson()) {
            Response::json([
                'ok' => true,
                'data' => [
                    'servicos' => $servicos,
                    'paginacao' => [
                        'total' => $lista['total'],
                        'pagina' => $lista['pagina'],
                        'total_paginas' => $lista['total_paginas'],
                        'por_pagina' => $lista['por_pagina'],
                    ],
                    'filtros' => $lista['filtros'],
                    'ordem' => $lista['ordem'],
                    'direcao' => $lista['direcao'],
                ],
                'csrf' => csrf_token(),
            ], $status);
        }

        if ($status !== 200) {
            http_response_code($status);
        }

        View::render('app.servicos-catalogo', [
            'pageTitle' => 'Catálogo de serviços — Blue Box',
            'usuario' => Auth::requireUser(),
            'navItems' => Navigation::items(),
            'settingsItems' => Navigation::settings(),
            'servicos' => $servicos,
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
            'editando' => $editando?->toArray(true),
            'confirmando' => $confirmando?->toArray(true),
            'abrirModal' => $abrirModal && $editando === null,
            'somenteLeitura' => !$admin,
        ], 'app');
    }

    /**
     * @return array{busca:string,status:string}
     */
    private function filtros(Request $request): array
    {
        $status = strtolower($this->stringQuery($request, 'status', 'todos'));

        if (!in_array($status, ['todos', 'ativos', 'inativos'], true)) {
            $status = 'todos';
        }

        return [
            'busca' => $this->stringQuery($request, 'busca'),
            'status' => $status,
        ];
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

        return in_array($ordem, ['nome', 'criado'], true) ? $ordem : 'nome';
    }

    private function direcao(Request $request): string
    {
        return strtolower($this->stringQuery($request, 'dir', 'asc')) === 'desc' ? 'desc' : 'asc';
    }

    /**
     * @param array{busca:string,status:string} $filtros
     */
    private function queryFiltros(array $filtros, string $ordem, string $direcao, int $pagina): string
    {
        $query = array_filter($filtros, static fn (string $valor): bool => $valor !== '' && $valor !== 'todos');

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
        return [
            'nome' => $this->text($request->input('nome')),
            'descricao' => $this->text($request->input('descricao')),
            'valor_referencia' => $this->text($request->input('valor_referencia')),
            'ativo' => $this->text($request->input('ativo', '1')),
        ];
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

    private function listaUrl(Request $request): string
    {
        $query = [];

        foreach (self::FILTROS as $campo) {
            $valor = $this->stringQuery($request, $campo);
            if ($valor !== '' && $valor !== 'todos') {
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

        return '/servicos' . ($query === [] ? '' : '?' . http_build_query($query));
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
            'erro' => 500,
            default => 422,
        };
    }

    private function notFound(Request $request, string $message = 'Serviço não encontrado.'): never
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

        Logger::security('Acesso negado à escrita de serviços.', [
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
                    'message' => 'Apenas o administrador pode alterar serviços.',
                ],
            ], 403);
        }

        abort(403, 'Apenas o administrador pode alterar serviços.');
    }

    private function id(string $value): int
    {
        return preg_match('/^\d+$/', $value) === 1 ? (int) $value : 0;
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
