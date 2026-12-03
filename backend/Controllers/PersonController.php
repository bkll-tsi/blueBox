<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Pessoa;
use App\Services\PersonService;
use App\Support\Auth;
use App\Support\Flash;
use App\Support\Logger;

/**
 * Pessoas do negócio (TASK-17).
 *
 * O índice entrega o fragmento HTML da aba Pessoas. Cadastro e exclusão usam
 * POST com CSRF; o cadastro responde JSON (201) para XHR e redireciona no
 * fallback sem JavaScript. A exclusão é autorizada no servidor (administrador
 * ou autor do cadastro), nunca apenas pelo HTML.
 */
final class PersonController
{
    private PersonService $service;

    public function __construct(?PersonService $service = null)
    {
        $this->service = $service ?? new PersonService();
    }

    public function index(Request $request, string $id): void
    {
        $negocioId = $this->id($id, PersonService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();
        $contaId = Auth::contaId();

        if ($this->service->negocio($negocioId, $contaId) === null) {
            abort(404, PersonService::MSG_NEGOCIO_NAO_ENCONTRADO);
        }

        $pessoas = $this->service->listar($negocioId, $contaId);
        $admin = $usuario->isAdmin();
        $pessoasUrl = url('/funil/negocios/' . $negocioId . '/pessoas');
        $podeExcluir = fn (Pessoa $pessoa): bool => $this->service->podeExcluir($pessoa, $usuario);

        ob_start();
        require BASE_PATH . '/frontend/components/deal/tabs/pessoas.php';
        $html = (string) ob_get_clean();

        Response::html($html, 200);
    }

    public function store(Request $request, string $id): void
    {
        $negocioId = $this->id($id, PersonService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();

        $result = $this->service->criar(
            Auth::contaId(),
            $negocioId,
            $usuario,
            $request->input('nome'),
            $request->input('email'),
            $request->input('telefone'),
            $request->input('cargo'),
            $request->input('principal')
        );

        $this->responder($request, $result, $negocioId, 201);
    }

    public function destroy(Request $request, string $id, string $pessoaId): void
    {
        $negocioId = $this->id($id, PersonService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $pessoaId = $this->id($pessoaId, PersonService::MSG_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();

        $result = $this->service->excluir(
            $pessoaId,
            $negocioId,
            Auth::contaId(),
            $usuario
        );

        $this->responder($request, $result, $negocioId, 200);
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>,pessoa?:Pessoa} $result
     */
    private function responder(Request $request, array $result, int $negocioId, int $successStatus): never
    {
        if (($result['ok'] ?? false) === true) {
            $pessoa = $result['pessoa'] ?? null;

            if ($request->wantsJson()) {
                Response::json([
                    'ok' => true,
                    'data' => $pessoa instanceof Pessoa ? $pessoa->toArray() : [],
                    'message' => (string) $result['message'],
                    'csrf' => csrf_token(),
                ], $successStatus);
            }

            Flash::success((string) $result['message']);
            Response::redirect($this->destino($negocioId));
        }

        $code = (string) ($result['code'] ?? '');
        $status = $this->statusFor($code);

        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => strtoupper($code === '' ? 'ERROR' : $code),
                    'message' => (string) ($result['message'] ?? 'Não foi possível concluir a ação.'),
                    'fields' => $result['errors'] ?? [],
                ],
                'csrf' => csrf_token(),
            ], $status);
        }

        if (in_array($code, ['not_found', 'forbidden', 'erro'], true)) {
            abort($status, (string) ($result['message'] ?? 'Não foi possível concluir a ação.'));
        }

        Flash::error((string) ($result['message'] ?? 'Não foi possível concluir a ação.'));
        Response::redirect($this->destino($negocioId));
    }

    private function destino(int $negocioId): string
    {
        return '/funil/negocios/' . $negocioId . '?aba=pessoas#pessoas';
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
            Logger::security('ID inválido em rota de pessoas.', [
                'valor' => mb_substr($value, 0, 40, 'UTF-8'),
            ]);

            abort(404, $message);
        }

        return (int) $id;
    }
}
