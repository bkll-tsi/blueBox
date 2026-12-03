<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\ExecucaoServico;
use App\Repositories\ClienteRepository;
use App\Repositories\EquipeRepository;
use App\Repositories\ExecucaoRepository;
use App\Services\ExecutionUpdateService;
use App\Support\Auth;
use App\Support\Flash;
use App\Support\Logger;
use App\Support\Navigation;
use DateTimeImmutable;

/**
 * Serviços em execução (TASK-19).
 *
 * Leitura para administrador e colaborador; atualização de status somente
 * para administrador. Toda consulta e update é escopado pela conta da sessão.
 * A tela não cria nem exclui execuções e não expõe valores financeiros.
 */
final class ExecutionController
{
    private const STATUS = [
        ExecucaoServico::STATUS_PLANEJADO,
        ExecucaoServico::STATUS_EM_EXECUCAO,
        ExecucaoServico::STATUS_PAUSADO,
        ExecucaoServico::STATUS_CONCLUIDO,
        ExecucaoServico::STATUS_CANCELADO,
    ];

    private ExecucaoRepository $execucoes;

    private ExecutionUpdateService $service;

    private ClienteRepository $clientes;

    private EquipeRepository $equipe;

    public function __construct(
        ?ExecucaoRepository $execucoes = null,
        ?ExecutionUpdateService $service = null,
        ?ClienteRepository $clientes = null,
        ?EquipeRepository $equipe = null
    ) {
        $this->execucoes = $execucoes ?? new ExecucaoRepository();
        $this->service = $service ?? new ExecutionUpdateService();
        $this->clientes = $clientes ?? new ClienteRepository();
        $this->equipe = $equipe ?? new EquipeRepository();
    }

    public function index(Request $request): void
    {
        $contaId = Auth::contaId();
        $admin = Auth::isAdmin();
        $errors = [];
        $filtros = $this->filtros($request, $errors);
        $pagina = $this->pagina($request, $errors);

        $total = $this->execucoes->count($contaId, $filtros);
        $porPagina = ExecucaoRepository::POR_PAGINA;
        $totalPaginas = max(1, (int) ceil($total / $porPagina));
        $pagina = max(1, min($pagina, $totalPaginas));

        $lista = $this->execucoes->list(
            $contaId,
            $filtros,
            $porPagina,
            ($pagina - 1) * $porPagina
        );

        $hoje = new DateTimeImmutable('today');
        $inicioMes = $hoje->modify('first day of this month');
        $contadores = $this->execucoes->counters(
            $contaId,
            $hoje->format('Y-m-d'),
            $inicioMes->format('Y-m-d 00:00:00'),
            $inicioMes->modify('+1 month')->format('Y-m-d 00:00:00')
        );

        $atualizando = null;

        if ($admin && $this->intQuery($request, 'atualizar') > 0) {
            $atualizando = $this->execucoes->find($this->intQuery($request, 'atualizar'), $contaId);

            if ($atualizando === null) {
                $this->notFound($request);
            }
        }

        $queryFiltros = $this->queryFiltros($filtros, $pagina);
        $statusOpcoes = [];
        $transicoes = [];

        foreach (self::STATUS as $status) {
            $statusOpcoes[$status] = ExecutionUpdateService::rotulo($status);
            $transicoes[$status] = ExecutionUpdateService::transicoesPermitidas($status);
        }

        View::render('app.servicos-execucao', [
            'pageTitle' => 'Serviços em execução — Blue Box',
            'usuario' => Auth::requireUser(),
            'navItems' => Navigation::items(),
            'settingsItems' => Navigation::settings(),
            'execucoes' => array_map(
                static fn (ExecucaoServico $execucao): array => $execucao->toArray(),
                $lista
            ),
            'contadores' => $contadores,
            'total' => $total,
            'pagina' => $pagina,
            'totalPaginas' => $totalPaginas,
            'porPagina' => $porPagina,
            'filtros' => $filtros,
            'queryFiltros' => $queryFiltros,
            'statusOpcoes' => $statusOpcoes,
            'transicoes' => $transicoes,
            'responsaveis' => $this->responsaveis($contaId),
            'clientes' => $this->clientes($contaId),
            'errors' => $errors,
            'somenteLeitura' => !$admin,
            'atualizando' => $atualizando?->toArray(),
            'abrirModal' => $atualizando !== null,
            'retorno' => '/servicos/execucao' . ($queryFiltros !== '' ? '?' . $queryFiltros : ''),
        ], 'app');
    }

    public function update(Request $request, string $id): void
    {
        $this->assertAdmin($request);

        $execucaoId = $this->id($id);

        if ($execucaoId === 0) {
            $this->notFound($request);
        }

        $result = $this->service->alterarStatus(
            $execucaoId,
            Auth::contaId(),
            Auth::id(),
            $request->input('status'),
            $request->input('observacoes')
        );

        if (($result['ok'] ?? false) === true) {
            $execucao = $result['execucao'] ?? null;

            if ($request->wantsJson()) {
                $this->jsonSuccess(
                    (string) $result['message'],
                    $execucao instanceof ExecucaoServico ? [
                        'id' => $execucao->id,
                        'status' => $execucao->status,
                        'iniciado_em' => $execucao->iniciadoEm?->format('Y-m-d H:i:s'),
                        'concluido_em' => $execucao->concluidoEm?->format('Y-m-d H:i:s'),
                    ] : []
                );
            }

            Flash::success((string) $result['message']);
            Response::redirect($this->retorno($request));
        }

        if ((string) $result['code'] === 'not_found') {
            $this->notFound($request, (string) $result['message']);
        }

        if ($request->wantsJson()) {
            $this->jsonError($result, $this->statusFor((string) $result['code']));
        }

        Flash::error((string) $result['message']);
        Response::redirect($this->retorno($request));
    }

    /**
     * @param array<string, string> $errors
     * @return array{status:string,responsavel:int,cliente:int,de:string,ate:string}
     */
    private function filtros(Request $request, array &$errors): array
    {
        $status = strtolower($this->stringQuery($request, 'status'));

        if ($status !== '' && !in_array($status, self::STATUS, true)) {
            $errors['status'] = 'Filtro inválido.';
            $status = '';
        }

        $responsavel = $this->filtroId($request, 'responsavel', $errors);
        $cliente = $this->filtroId($request, 'cliente', $errors);

        $de = $this->dataQuery($request, 'de');
        if ($de === false) {
            $errors['de'] = 'Filtro inválido.';
            $de = '';
        }

        $ate = $this->dataQuery($request, 'ate');
        if ($ate === false) {
            $errors['ate'] = 'Filtro inválido.';
            $ate = '';
        }

        if ($de !== '' && $ate !== '' && $de > $ate) {
            $errors['periodo'] = 'Filtro inválido.';
        }

        return [
            'status' => $status,
            'responsavel' => $responsavel,
            'cliente' => $cliente,
            'de' => $de,
            'ate' => $ate,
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

    /**
     * @param array<string, string> $errors
     */
    private function filtroId(Request $request, string $campo, array &$errors): int
    {
        $raw = $this->stringQuery($request, $campo);

        if ($raw === '') {
            return 0;
        }

        if (preg_match('/^\d+$/', $raw) !== 1) {
            $errors[$campo] = 'Filtro inválido.';

            return 0;
        }

        return (int) $raw;
    }

    /**
     * @return string|false data válida em Y-m-d, string vazia ou false
     */
    private function dataQuery(Request $request, string $campo): string|false
    {
        $raw = $this->stringQuery($request, $campo);

        if ($raw === '') {
            return '';
        }

        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $raw);

        if ($data === false || $data->format('Y-m-d') !== $raw) {
            return false;
        }

        return $raw;
    }

    /**
     * @param array{status:string,responsavel:int,cliente:int,de:string,ate:string} $filtros
     */
    private function queryFiltros(array $filtros, int $pagina): string
    {
        $query = [];

        foreach (['status', 'responsavel', 'cliente', 'de', 'ate'] as $campo) {
            $valor = $filtros[$campo];

            if ($valor !== '' && $valor !== 0) {
                $query[$campo] = (string) $valor;
            }
        }

        if ($pagina > 1) {
            $query['pagina'] = (string) $pagina;
        }

        return http_build_query($query);
    }

    /**
     * @return array<int, array{id:int,nome:string}>
     */
    private function responsaveis(int $contaId): array
    {
        $responsaveis = [];

        foreach ($this->equipe->listar($contaId) as $membro) {
            if ($membro->isConvite()) {
                continue;
            }

            $responsaveis[] = [
                'id' => $membro->id,
                'nome' => $membro->nomeCompleto() !== '' ? $membro->nomeCompleto() : $membro->email,
            ];
        }

        return $responsaveis;
    }

    /**
     * @return array<int, array{id:int,nome:string}>
     */
    private function clientes(int $contaId): array
    {
        $clientes = [];

        foreach ($this->clientes->list($contaId, [], 100, 0) as $cliente) {
            $clientes[] = ['id' => $cliente->id, 'nome' => $cliente->nome];
        }

        return $clientes;
    }

    private function retorno(Request $request): string
    {
        $retorno = $request->input('retorno');
        $retorno = is_string($retorno) ? trim($retorno) : '';

        if ($retorno === '' || !str_starts_with($retorno, '/servicos/execucao')) {
            return '/servicos/execucao';
        }

        return $retorno;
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
            'conflito' => 409,
            'erro' => 500,
            default => 422,
        };
    }

    private function notFound(Request $request, string $message = 'Execução não encontrada.'): never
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

        Logger::security('Acesso negado à atualização de execuções.', [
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
                    'message' => 'Apenas o administrador pode atualizar execuções.',
                ],
            ], 403);
        }

        abort(403, 'Apenas o administrador pode atualizar execuções.');
    }

    private function id(string $value): int
    {
        return preg_match('/^\d+$/', $value) === 1 ? (int) $value : 0;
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
