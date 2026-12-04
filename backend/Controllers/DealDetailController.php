<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\DTO\DealDetail;
use App\Repositories\NegocioDetalheRepository;
use App\Services\CommentService;
use App\Services\DealInsightService;
use App\Services\PermissionService;
use App\Support\Auth;
use App\Support\Navigation;
use DateTimeImmutable;

/**
 * Detalhe do negócio: shell, Resumo e Histórico (TASK-12).
 *
 * A rota é somente leitura. Toda busca é escopada por `conta_id`; um negócio
 * de outra conta simplesmente não é encontrado e vira 404. O histórico é
 * servido em fragmento HTML para o "Carregar mais" sem nova página.
 */
final class DealDetailController
{
    private const ABA_PADRAO = 'resumo';

    /** @var array<int, array{key:string,label:string}> */
    private const ABAS = [
        ['key' => 'resumo', 'label' => 'Resumo'],
        ['key' => 'whatsapp', 'label' => 'WhatsApp'],
        ['key' => 'proposta', 'label' => 'Proposta'],
        ['key' => 'pessoas', 'label' => 'Pessoas'],
        ['key' => 'documentos', 'label' => 'Documentos'],
        ['key' => 'historico', 'label' => 'Histórico'],
    ];

    private NegocioDetalheRepository $repositorio;

    private DealInsightService $insights;

    private CommentService $comentarios;

    public function __construct(
        ?NegocioDetalheRepository $repositorio = null,
        ?DealInsightService $insights = null,
        ?CommentService $comentarios = null
    ) {
        $this->repositorio = $repositorio ?? new NegocioDetalheRepository();
        $this->insights = $insights ?? new DealInsightService();
        $this->comentarios = $comentarios ?? new CommentService();
    }

    public function show(Request $request, string $id): void
    {
        $negocioId = $this->id($id);
        $usuario = Auth::requireUser();
        $contaId = Auth::contaId();
        $admin = $usuario->isAdmin();

        $negocio = $this->repositorio->find($negocioId, $contaId, $admin);

        if ($negocio === null) {
            abort(404, 'Negócio não encontrado.');
        }

        $modal = $this->boolQuery($request, 'modal');
        $abaAtiva = $this->aba($request);
        $contato = $this->repositorio->clientContact($negocioId, $contaId);
        $ultimaInteracao = $this->repositorio->lastInteraction($negocioId, $contaId);
        $proximaTarefa = $this->repositorio->nextTask($negocioId, $contaId);
        $pessoas = $this->repositorio->peopleSummary($negocioId, $contaId);
        $podeEditar = PermissionService::can($usuario, 'negocio.editar');
        $podeMover = PermissionService::can($usuario, 'negocio.mover');

        $hoje = new DateTimeImmutable('today');
        $diasInteracao = null;
        if ($ultimaInteracao !== null) {
            $diasInteracao = max(0, (int) $ultimaInteracao->setTime(0, 0, 0)->diff($hoje)->format('%a'));
        }

        $diasUltimaAtividade = $diasInteracao === null
            ? $negocio->diasEtapa
            : min($negocio->diasEtapa, $diasInteracao);

        $negocioArray = ($admin
            ? \App\Support\DealPresenter::forAdmin($negocio)
            : \App\Support\DealPresenter::forColaborador($negocio))->toArray($admin);

        $sinais = [
            'hoje' => $hoje,
            'dias_etapa' => $negocio->diasEtapa,
            'dias_ultima_atividade' => $diasUltimaAtividade,
            'dias_desde_interacao' => $diasInteracao,
            'ultima_interacao' => $ultimaInteracao,
            'proxima_tarefa' => $proximaTarefa,
            'servico_id' => $negocio->servicoId,
            'servico_nome' => $negocio->servicoNome,
            'condicao_pagamento' => $negocio->condicaoPagamento,
            'pessoa_principal' => $pessoas['principal'],
            'pessoas_total' => $pessoas['total'],
        ];

        $score = $this->insights->score($negocioArray, $sinais);
        $saude = $this->insights->saude($score);
        $resumo = $this->insights->resumir($negocioArray, $sinais, $score);
        $probabilidadeEtapa = $negocio->etapa->probabilidade();
        $valorPonderadoCentavos = $admin && $negocio->valorCentavos !== null
            ? intdiv($negocio->valorCentavos * $probabilidadeEtapa, 100)
            : null;

        $detail = DealDetail::fromNegocio(
            $negocio,
            $admin,
            $score,
            $saude['label'],
            $saude['tom'],
            $resumo,
            $ultimaInteracao,
            $proximaTarefa,
            $pessoas['total'],
            $pessoas['principal'],
            $podeEditar,
            $contato
        );

        $historico = $this->repositorio->history($negocioId, $contaId, 31, 0);
        $historicoTemMais = count($historico) > 30;
        $historico = array_slice($historico, 0, 30);
        $comentarios = $this->comentarios->listar($negocioId, $contaId);
        $mencoes = $this->comentarios->mencionaveis($contaId, $usuario->id);

        $base = '/funil/negocios/' . $negocioId;
        $sufixoModal = $modal ? '&modal=1' : '';
        $abas = [];
        foreach (self::ABAS as $aba) {
            $abas[] = [
                'key' => $aba['key'],
                'label' => $aba['label'],
                'url' => url($base) . '?aba=' . $aba['key'] . $sufixoModal . '#' . $aba['key'],
            ];
        }

        $tabBase = url($base);
        $historicoTabUrl = $tabBase . '/historico/aba';
        $comentariosUrl = $tabBase . '/comentarios';
        $asyncUrls = [
            'whatsapp' => $tabBase . '/whatsapp',
            'proposta' => $tabBase . '/proposta',
            'pessoas' => $tabBase . '/pessoas',
            'documentos' => $tabBase . '/documentos',
        ];
        $asyncFallbacks = [
            'whatsapp' => $tabBase . '/interacoes',
            'proposta' => $tabBase . '/propostas',
            'pessoas' => $tabBase . '/pessoas',
            'documentos' => $tabBase . '/documentos',
        ];

        $propostaDestaque = $this->intQuery($request, 'proposta');

        if ($propostaDestaque > 0) {
            $query = '?proposta=' . $propostaDestaque;
            $asyncUrls['proposta'] .= $query;
            $asyncFallbacks['proposta'] .= $query;
        }

        View::render('app.negocio-detalhe', [
            'pageTitle' => $negocio->titulo . ' — Detalhe do negócio — Blue Box',
            'bodyClass' => 'app-body--deal-detail' . ($modal ? ' app-body--deal-modal' : ''),
            'usuario' => $usuario,
            'navItems' => Navigation::items(),
            'settingsItems' => Navigation::settings(),
            'admin' => $admin,
            'detail' => $detail,
            'negocio' => $negocio,
            'valorPonderadoCentavos' => $valorPonderadoCentavos,
            'probabilidadeEtapa' => $probabilidadeEtapa,
            'modal' => $modal,
            'abaAtiva' => $abaAtiva,
            'abas' => $abas,
            'asyncUrls' => $asyncUrls,
            'asyncFallbacks' => $asyncFallbacks,
            'podeEditar' => $podeEditar,
            'podeMover' => $podeMover,
            'moverUrl' => url('/funil/negocios/' . $negocioId . '/etapa'),
            'editarUrl' => url('/funil?negocio=' . $negocioId . '&editar=' . $negocioId),
            'voltarUrl' => url('/funil'),
            'historicoItens' => $historico,
            'historicoPagina' => 1,
            'historicoTemMais' => $historicoTemMais,
            'historicoUrl' => $tabBase . '/historico',
            'historicoTabUrl' => $historicoTabUrl,
            'historicoModo' => 'completo',
            'comentarios' => $comentarios,
            'comentariosUrl' => $comentariosUrl,
            'documentosUrl' => $tabBase . '/documentos',
            'mencoes' => $mencoes,
            'tasksUrl' => $this->moduloDisponivel('deal-tasks.php') ? $tabBase . '/tarefas' : null,
            'actionsUrl' => $this->moduloDisponivel('deal-outcome.php') ? $tabBase . '/acoes' : null,
        ], 'app');
    }

    public function history(Request $request, string $id): void
    {
        $negocioId = $this->id($id);
        $contaId = Auth::contaId();

        if ($this->repositorio->find($negocioId, $contaId, false) === null) {
            abort(404, 'Negócio não encontrado.');
        }

        $pagina = $this->pagina($request);
        $offset = ($pagina - 1) * 30;
        $itens = $this->repositorio->history($negocioId, $contaId, 31, $offset);
        $temMais = count($itens) > 30;
        $itens = array_slice($itens, 0, 30);

        $historicoItens = $itens;
        $historicoPagina = $pagina;
        $historicoTemMais = $temMais;
        $historicoUrl = url('/funil/negocios/' . $negocioId . '/historico');
        $historicoModo = 'fragmento';

        ob_start();
        require BASE_PATH . '/frontend/components/deal/tabs/historico.php';
        $html = (string) ob_get_clean();

        Response::html($html, 200);
    }

    /**
     * Fragmento completo da aba Histórico para atualização após comentar.
     */
    public function historyTab(Request $request, string $id): void
    {
        $negocioId = $this->id($id);
        $usuario = Auth::requireUser();
        $contaId = Auth::contaId();

        if ($this->repositorio->find($negocioId, $contaId, false) === null) {
            abort(404, 'Negócio não encontrado.');
        }

        $historico = $this->repositorio->history($negocioId, $contaId, 31, 0);
        $historicoTemMais = count($historico) > 30;
        $historicoItens = array_slice($historico, 0, 30);
        $historicoPagina = 1;
        $historicoUrl = url('/funil/negocios/' . $negocioId . '/historico');
        $historicoTabUrl = url('/funil/negocios/' . $negocioId . '/historico/aba');
        $historicoModo = 'completo';
        $comentarios = $this->comentarios->listar($negocioId, $contaId);
        $comentariosUrl = url('/funil/negocios/' . $negocioId . '/comentarios');
        $documentosUrl = url('/funil/negocios/' . $negocioId . '/documentos');
        $mencoes = $this->comentarios->mencionaveis($contaId, $usuario->id);

        ob_start();
        require BASE_PATH . '/frontend/components/deal/tabs/historico.php';
        $html = (string) ob_get_clean();

        Response::html($html, 200);
    }

    private function id(string $value): int
    {
        if (preg_match('/^[1-9]\d*$/', $value) !== 1) {
            abort(404, 'Negócio não encontrado.');
        }

        $id = (int) $value;

        if ($id <= 0) {
            abort(404, 'Negócio não encontrado.');
        }

        return $id;
    }

    private function aba(Request $request): string
    {
        $valor = $request->query('aba');
        $valor = is_string($valor) ? mb_strtolower(trim($valor), 'UTF-8') : '';

        foreach (self::ABAS as $aba) {
            if ($aba['key'] === $valor) {
                return $valor;
            }
        }

        return self::ABA_PADRAO;
    }

    private function pagina(Request $request): int
    {
        $valor = $request->query('pagina');

        if (is_string($valor) && preg_match('/^\d+$/', trim($valor)) === 1) {
            return max(1, (int) trim($valor));
        }

        return 1;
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

    private function boolQuery(Request $request, string $key): bool
    {
        $valor = $request->query($key);

        if (is_bool($valor)) {
            return $valor;
        }

        return is_string($valor)
            && in_array(mb_strtolower(trim($valor), 'UTF-8'), ['1', 'true', 'on', 'sim'], true);
    }

    private function moduloDisponivel(string $arquivo): bool
    {
        return is_file(BASE_PATH . '/backend/routes/' . $arquivo);
    }
}
