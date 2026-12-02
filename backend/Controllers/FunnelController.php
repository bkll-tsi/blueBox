<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\View;
use App\Models\Cliente;
use App\Models\Enums\EtapaNegocio;
use App\Models\Enums\OrigemNegocio;
use App\Models\Servico;
use App\Models\Usuario;
use App\Services\DealService;
use App\Services\PermissionService;
use App\Support\Auth;
use App\Support\DealPresenter;
use App\Support\Navigation;

/**
 * Quadro do funil de vendas.
 *
 * A tela é renderizada no servidor e funciona sem JavaScript. O mesmo HTML é
 * usado pelo `fetch` dos filtros, que substitui apenas indicadores e quadro.
 */
final class FunnelController
{
    private DealService $service;

    public function __construct(?DealService $service = null)
    {
        $this->service = $service ?? new DealService();
    }

    public function index(Request $request): void
    {
        $this->render($request);
    }

    /**
     * Renderização compartilhada com o DealWriteController para devolver
     * validações por campo no mesmo modal.
     *
     * @param array<string, string> $errors
     * @param array<string, string> $old
     */
    public function render(
        Request $request,
        array $errors = [],
        array $old = [],
        ?int $editandoId = null,
        int $status = 200,
        bool $abrirNovo = false
    ): void {
        $usuario = Auth::requireUser();
        $contaId = Auth::contaId();
        $admin = $usuario->isAdmin();
        $podeEditar = PermissionService::can($usuario, 'negocio.editar');
        $filtros = $this->filtros($request);

        $resultado = $this->service->listarFunnel($contaId, $admin, $filtros);
        $opcoes = $this->service->opcoes($contaId, $admin);

        if ($editandoId === null) {
            $editandoId = $this->intQuery($request, 'editar');
        }

        if ($editandoId !== null && $editandoId > 0 && !$podeEditar) {
            abort(403, PermissionService::MSG_NEGADA);
        }

        $editando = null;
        if ($editandoId !== null && $editandoId > 0) {
            $editando = $this->service->buscar($editandoId, $contaId, $admin);

            if ($editando === null) {
                abort(404, 'Negócio não encontrado.');
            }

            if (!$editando->estaAberto()) {
                abort(409, DealService::MSG_TERMINAL_EDICAO);
            }
        }

        if ($request->query('novo') !== null) {
            $abrirNovo = true;
        }

        if ($editando !== null) {
            $abrirNovo = true;
        }

        $etapaPadrao = EtapaNegocio::Prospeccao;
        $etapaQuery = $request->query('etapa');

        if (is_string($etapaQuery)) {
            $etapaPadrao = EtapaNegocio::tryFrom(trim($etapaQuery)) ?? EtapaNegocio::Prospeccao;
        }

        $cardsPorEtapa = [];
        foreach (EtapaNegocio::cases() as $etapa) {
            $cardsPorEtapa[$etapa->value] = array_map(
                static fn ($negocio): array => DealPresenter::present($negocio, $admin),
                $resultado['por_etapa'][$etapa->value] ?? []
            );
        }

        $clientes = array_map(
            static fn (Cliente $cliente): array => [
                'id' => $cliente->id,
                'nome' => $cliente->nome,
                'cidade' => $cliente->cidade,
                'uf' => $cliente->uf,
            ],
            $opcoes['clientes']
        );

        $responsaveis = array_map(
            static fn (Usuario $responsavel): array => [
                'id' => $responsavel->id,
                'nome' => $responsavel->nome,
                'sobrenome' => $responsavel->sobrenome,
            ],
            $opcoes['responsaveis']
        );

        $servicos = array_map(
            static fn (Servico $servico): array => [
                'id' => $servico->id,
                'nome' => $servico->nome,
            ],
            $opcoes['servicos']
        );

        // Garante que o negócio em edição continue com as opções atuais mesmo
        // quando cliente/serviço/responsável não estão na primeira página.
        if ($editando !== null) {
            if (!in_array($editando->clienteId, array_column($clientes, 'id'), true)) {
                $clientes[] = [
                    'id' => $editando->clienteId,
                    'nome' => $editando->clienteNome ?? ('Cliente #' . $editando->clienteId),
                    'cidade' => $editando->clienteCidade,
                    'uf' => $editando->clienteUf,
                ];
            }

            if (!in_array($editando->responsavelId, array_column($responsaveis, 'id'), true)) {
                $responsaveis[] = [
                    'id' => $editando->responsavelId,
                    'nome' => $editando->responsavelNome ?? ('Usuário #' . $editando->responsavelId),
                    'sobrenome' => $editando->responsavelSobrenome ?? '',
                ];
            }

            if ($editando->servicoId !== null
                && !in_array($editando->servicoId, array_column($servicos, 'id'), true)) {
                $servicos[] = [
                    'id' => $editando->servicoId,
                    'nome' => $editando->servicoNome ?? ('Serviço #' . $editando->servicoId),
                ];
            }
        }

        if ($status !== 200) {
            http_response_code($status);
        }

        View::render('app.funil', [
            'pageTitle' => 'Funil de vendas — Blue Box',
            'bodyClass' => 'app-body--funnel',
            'usuario' => $usuario,
            'navItems' => Navigation::items(),
            'settingsItems' => Navigation::settings(),
            'admin' => $admin,
            'podeCriar' => PermissionService::can($usuario, 'negocio.criar'),
            'podeEditar' => $podeEditar,
            'podeExcluir' => PermissionService::can($usuario, 'negocio.excluir'),
            'etapas' => EtapaNegocio::opcoes(),
            'origens' => OrigemNegocio::opcoes(),
            'cardsPorEtapa' => $cardsPorEtapa,
            'totaisEtapa' => $resultado['totais_etapa'],
            'ocultosEtapa' => $resultado['ocultos'],
            'totalCards' => $resultado['total'],
            'indicadores' => $resultado['indicadores'],
            'filtros' => $resultado['filtros'],
            'clientesOpcoes' => $clientes,
            'responsaveisOpcoes' => $responsaveis,
            'servicosOpcoes' => $servicos,
            'errors' => $errors,
            'old' => $old,
            'editando' => $editando !== null
                ? DealPresenter::present($editando, $admin)
                : null,
            'editarId' => $editando?->id,
            'abrirNovo' => $abrirNovo,
            'etapaPadrao' => $etapaPadrao->value,
            'csrf' => csrf_token(),
        ], 'app');
    }

    /**
     * @return array<string, string>
     */
    public function oldFromRequest(Request $request, bool $admin): array
    {
        $old = [
            'titulo' => $this->text($request->input('titulo')),
            'cliente_id' => $this->text($request->input('cliente_id')),
            'responsavel_id' => $this->text($request->input('responsavel_id')),
            'servico_id' => $this->text($request->input('servico_id')),
            'etapa' => $this->text($request->input('etapa')),
            'origem' => $this->text($request->input('origem')),
            'previsao_fechamento' => $this->text($request->input('previsao_fechamento')),
            'condicao_pagamento' => $this->text($request->input('condicao_pagamento')),
            'concorrente' => $this->text($request->input('concorrente')),
        ];

        if ($admin) {
            $old['valor'] = $this->text($request->input('valor'));
        }

        return $old;
    }

    /**
     * @return array{responsavel:?int,cliente:?int,origem:?string,de:?string,ate:?string,prioridades:bool}
     */
    private function filtros(Request $request): array
    {
        $responsavel = $this->intQuery($request, 'responsavel_id');
        if ($responsavel === 0) {
            $responsavel = $this->intQuery($request, 'responsavel');
        }

        $cliente = $this->intQuery($request, 'cliente_id');
        if ($cliente === 0) {
            $cliente = $this->intQuery($request, 'cliente');
        }

        $origem = OrigemNegocio::normalizar($this->stringQuery($request, 'origem'));
        $de = $this->dateQuery($request, 'de');
        $ate = $this->dateQuery($request, 'ate');

        $prioridades = $this->stringQuery($request, 'prioridades');
        $prioridades = in_array(mb_strtolower($prioridades, 'UTF-8'), ['1', 'true', 'on', 'sim'], true);

        return [
            'responsavel' => $responsavel > 0 ? $responsavel : null,
            'cliente' => $cliente > 0 ? $cliente : null,
            'origem' => $origem?->value,
            'de' => $de,
            'ate' => $ate,
            'prioridades' => $prioridades,
        ];
    }

    private function dateQuery(Request $request, string $key): ?string
    {
        $valor = $this->stringQuery($request, $key);

        if ($valor === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y'] as $formato) {
            $data = \DateTimeImmutable::createFromFormat('!' . $formato, $valor);

            if ($data instanceof \DateTimeImmutable && $data->format($formato) === $valor) {
                return $data->format('Y-m-d');
            }
        }

        return null;
    }

    private function stringQuery(Request $request, string $key, string $default = ''): string
    {
        $valor = $request->query($key, $default);

        return is_string($valor) ? trim($valor) : $default;
    }

    private function intQuery(Request $request, string $key): int
    {
        $valor = $this->stringQuery($request, $key);

        return preg_match('/^\d+$/', $valor) === 1 ? (int) $valor : 0;
    }

    private function text(mixed $valor): string
    {
        return is_string($valor) ? trim($valor) : '';
    }
}
