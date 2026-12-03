<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Interacao;
use App\Services\InteractionService;
use App\Support\Auth;
use App\Support\Flash;
use App\Support\Logger;

/**
 * Histórico manual de WhatsApp do negócio (TASK-16).
 *
 * O índice entrega o fragmento HTML da aba WhatsApp, com formulário compacto e
 * timeline paginada. O POST registra a interação e responde JSON para XHR ou
 * redireciona no fallback sem JavaScript. Não há chat, envio de mensagem nem
 * integração com a API do WhatsApp.
 */
final class InteractionController
{
    private InteractionService $service;

    public function __construct(?InteractionService $service = null)
    {
        $this->service = $service ?? new InteractionService();
    }

    public function index(Request $request, string $id): void
    {
        $negocioId = $this->id($id, InteractionService::MSG_NEGOCIO_NAO_ENCONTRADO);
        Auth::requireUser();
        $contaId = Auth::contaId();

        if ($this->service->negocio($negocioId, $contaId) === null) {
            abort(404, InteractionService::MSG_NEGOCIO_NAO_ENCONTRADO);
        }

        $contato = $this->service->contato($negocioId, $contaId);
        $pagina = $this->pagina($request);
        $lista = $this->service->listar($negocioId, $contaId, $pagina);

        $interacoes = $lista['itens'];
        $whatsappPagina = $lista['pagina'];
        $whatsappTemMais = $lista['temMais'];
        $whatsappModo = $pagina > 1 ? 'fragmento' : 'completo';
        $whatsappUrl = url('/funil/negocios/' . $negocioId . '/interacoes');
        $whatsappActionUrl = $whatsappUrl;
        $errors = [];
        $valores = [
            'resumo' => '',
            'data_interacao' => date('Y-m-d\TH:i'),
        ];

        ob_start();
        require BASE_PATH . '/frontend/components/deal/tabs/whatsapp.php';
        $html = (string) ob_get_clean();

        Response::html($html, 200);
    }

    public function store(Request $request, string $id): void
    {
        $negocioId = $this->id($id, InteractionService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();

        if ($this->service->negocio($negocioId, Auth::contaId()) === null) {
            if ($request->wantsJson()) {
                Response::json([
                    'ok' => false,
                    'error' => [
                        'code' => 'NOT_FOUND',
                        'message' => InteractionService::MSG_NEGOCIO_NAO_ENCONTRADO,
                        'fields' => [],
                    ],
                    'csrf' => csrf_token(),
                ], 404);
            }

            abort(404, InteractionService::MSG_NEGOCIO_NAO_ENCONTRADO);
        }

        $result = $this->service->registrar(
            Auth::contaId(),
            $negocioId,
            $usuario,
            $request->input('resumo'),
            $request->input('data_interacao')
        );

        $this->responder($request, $result, $negocioId);
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>,interacao?:Interacao} $result
     */
    private function responder(Request $request, array $result, int $negocioId): never
    {
        if (($result['ok'] ?? false) === true) {
            $interacao = $result['interacao'] ?? null;

            if ($request->wantsJson()) {
                Response::json([
                    'ok' => true,
                    'data' => $interacao instanceof Interacao ? $interacao->toArray() : [],
                    'message' => (string) $result['message'],
                    'csrf' => csrf_token(),
                ], 201);
            }

            Flash::success((string) $result['message']);
            Response::redirect($this->destino($negocioId));
        }

        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => strtoupper((string) ($result['code'] ?? 'ERROR')),
                    'message' => (string) ($result['message'] ?? InteractionService::MSG_FALHA),
                    'fields' => $result['errors'] ?? [],
                ],
                'csrf' => csrf_token(),
            ], $this->statusFor((string) ($result['code'] ?? '')));
        }

        Flash::error((string) ($result['message'] ?? InteractionService::MSG_FALHA));
        Response::redirect($this->destino($negocioId));
    }

    private function destino(int $negocioId): string
    {
        return '/funil/negocios/' . $negocioId . '?aba=whatsapp#whatsapp';
    }

    private function statusFor(string $code): int
    {
        return match ($code) {
            'not_found' => 404,
            'erro' => 500,
            default => 422,
        };
    }

    private function pagina(Request $request): int
    {
        $valor = $request->query('pagina');

        if (is_string($valor) && preg_match('/^\d+$/', trim($valor)) === 1) {
            return max(1, (int) trim($valor));
        }

        return 1;
    }

    private function id(string $value, string $message): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($id === false) {
            Logger::security('ID inválido em rota de interações.', [
                'valor' => mb_substr($value, 0, 40, 'UTF-8'),
            ]);

            abort(404, $message);
        }

        return (int) $id;
    }
}
