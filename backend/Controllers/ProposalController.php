<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Proposta;
use App\Services\PermissionService;
use App\Services\ProposalService;
use App\Support\Auth;
use App\Support\Flash;
use App\Support\Logger;

/**
 * Proposta comercial do negócio (TASK-15).
 *
 * O índice entrega o fragmento HTML da aba Proposta. Quem tem a permissão
 * global de edição gerencia valores e novas versões; os demais convidados veem
 * o histórico sem valores e podem solicitar aprovação. A decisão da aprovação
 * é exclusiva do administrador. As escritas
 * respondem JSON para XHR e redirecionam no fallback sem JavaScript.
 */
final class ProposalController
{
    private ProposalService $service;

    public function __construct(?ProposalService $service = null)
    {
        $this->service = $service ?? new ProposalService();
    }

    public function index(Request $request, string $id): void
    {
        $negocioId = $this->id($id, ProposalService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();
        $contaId = Auth::contaId();
        $propsUrl = url('/funil/negocios/' . $negocioId . '/propostas');

        $negocio = $this->service->negocio($negocioId, $contaId);

        if ($negocio === null) {
            abort(404, ProposalService::MSG_NEGOCIO_NAO_ENCONTRADO);
        }

        $admin = $usuario->isAdmin();
        $podeGerenciar = PermissionService::can($usuario, 'proposta.gerenciar');
        $propostas = $this->service->listar($negocioId, $contaId, $podeGerenciar);
        $podeRegistrar = $podeGerenciar && $negocio->estaAberto();
        $destaqueId = $this->intQuery($request, 'proposta');
        $errors = [];
        $valores = [
            'descricao' => '',
            'condicao_pagamento' => '',
            'valor' => '',
            'itens' => [
                ['descricao' => '', 'quantidade' => '1', 'valor_unitario' => ''],
            ],
            'desconto_percentual' => '0',
            'custo_estimado' => '',
        ];

        ob_start();
        require BASE_PATH . '/frontend/components/deal/tabs/proposta.php';
        $html = (string) ob_get_clean();

        Response::html($html, 200);
    }

    public function store(Request $request, string $id): void
    {
        $negocioId = $this->id($id, ProposalService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();

        if (!PermissionService::can($usuario, 'proposta.gerenciar')) {
            if ($request->wantsJson()) {
                Response::json([
                    'ok' => false,
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => ProposalService::MSG_ADMIN,
                        'fields' => [],
                    ],
                    'csrf' => csrf_token(),
                ], 403);
            }

            abort(403, ProposalService::MSG_ADMIN);
        }

        $result = $this->service->registrar(
            Auth::contaId(),
            $negocioId,
            $usuario,
            $request->input('descricao'),
            $request->input('condicao_pagamento'),
            $request->input('valor'),
            $request->input('itens'),
            $request->input('desconto_percentual'),
            $request->input('custo_estimado')
        );

        $this->responder($request, $result, $negocioId);
    }

    public function requestApproval(Request $request, string $id, string $propostaId): void
    {
        $negocioId = $this->id($id, ProposalService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $propostaId = $this->id($propostaId, ProposalService::MSG_PROPOSTA_NAO_ENCONTRADA);
        $usuario = Auth::requireUser();

        $result = $this->service->solicitarAprovacao(
            Auth::contaId(),
            $negocioId,
            $propostaId,
            $usuario
        );

        $this->responder($request, $result, $negocioId, 200);
    }

    public function decideApproval(Request $request, string $id, string $propostaId): void
    {
        $negocioId = $this->id($id, ProposalService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $propostaId = $this->id($propostaId, ProposalService::MSG_PROPOSTA_NAO_ENCONTRADA);
        $usuario = Auth::requireUser();

        $result = $this->service->decidirAprovacao(
            Auth::contaId(),
            $negocioId,
            $propostaId,
            $usuario,
            $request->input('acao'),
            $request->input('motivo')
        );

        $this->responder($request, $result, $negocioId, 200);
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>,proposta?:Proposta} $result
     */
    private function responder(Request $request, array $result, int $negocioId, int $successStatus = 201): never
    {
        if (($result['ok'] ?? false) === true) {
            $proposta = $result['proposta'] ?? null;

            if ($request->wantsJson()) {
                Response::json([
                    'ok' => true,
                    'data' => $proposta instanceof Proposta ? $proposta->toArray(Auth::isAdmin()) : [],
                    'message' => (string) $result['message'],
                    'csrf' => csrf_token(),
                ], $successStatus);
            }

            Flash::success((string) $result['message']);
            Response::redirect($this->destino($negocioId));
        }

        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => strtoupper((string) ($result['code'] ?? 'ERROR')),
                    'message' => (string) ($result['message'] ?? 'Não foi possível concluir a ação.'),
                    'fields' => $result['errors'] ?? [],
                ],
                'csrf' => csrf_token(),
            ], $this->statusFor((string) ($result['code'] ?? '')));
        }

        Flash::error((string) ($result['message'] ?? 'Não foi possível concluir a ação.'));
        Response::redirect($this->destino($negocioId));
    }

    private function destino(int $negocioId): string
    {
        return '/funil/negocios/' . $negocioId . '?aba=proposta#proposta';
    }

    private function statusFor(string $code): int
    {
        return match ($code) {
            'not_found' => 404,
            'forbidden' => 403,
            'terminal', 'aprovacao_pendente', 'aprovacao_aprovada', 'nao_pendente' => 409,
            'erro' => 500,
            default => 422,
        };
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

    private function id(string $value, string $message): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($id === false) {
            Logger::security('ID inválido em rota de propostas.', [
                'valor' => mb_substr($value, 0, 40, 'UTF-8'),
            ]);

            abort(404, $message);
        }

        return (int) $id;
    }
}
