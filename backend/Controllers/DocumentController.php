<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Documento;
use App\Services\DocumentService;
use App\Support\Auth;
use App\Support\Flash;
use App\Support\Logger;

/**
 * Documentos do negócio (TASK-14).
 *
 * O índice entrega o fragmento HTML da aba Documentos. Upload e exclusão usam
 * POST com CSRF; o upload também responde JSON (201) para o progresso via XHR.
 * Download é sempre servido pelo controller, nunca por link para `storage/`.
 */
final class DocumentController
{
    private DocumentService $service;

    public function __construct(?DocumentService $service = null)
    {
        $this->service = $service ?? new DocumentService();
    }

    public function index(Request $request, string $id): void
    {
        $negocioId = $this->id($id, DocumentService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();
        $contaId = Auth::contaId();

        if (!$this->service->negocioPertenceConta($negocioId, $contaId)) {
            abort(404, DocumentService::MSG_NEGOCIO_NAO_ENCONTRADO);
        }

        $documentos = $this->service->listar($negocioId, $contaId);
        $admin = $usuario->isAdmin();
        $docsUrl = url('/funil/negocios/' . $negocioId . '/documentos');

        ob_start();
        require BASE_PATH . '/frontend/components/deal/tabs/documentos.php';
        $html = (string) ob_get_clean();

        Response::html($html, 200);
    }

    public function store(Request $request, string $id): void
    {
        $negocioId = $this->id($id, DocumentService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();

        $result = $this->service->upload(
            Auth::contaId(),
            $negocioId,
            $usuario,
            $request->file('arquivo'),
            $request->input('link'),
            $request->input('nome_exibicao'),
            $request->input('tipo_documento'),
            $request->input('tipo_documento_nome')
        );

        $this->responder($request, $result, $negocioId, 201);
    }

    public function download(Request $request, string $id, string $docId): void
    {
        $negocioId = $this->id($id, DocumentService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $documentoId = $this->id($docId, DocumentService::MSG_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();

        $result = $this->service->download(
            $documentoId,
            $negocioId,
            Auth::contaId(),
            $usuario
        );

        if (($result['ok'] ?? false) !== true) {
            $status = $this->statusFor((string) ($result['code'] ?? ''));
            abort($status, (string) ($result['message'] ?? DocumentService::MSG_ARQUIVO_INDISPONIVEL));
        }

        $documento = $result['documento'] ?? null;
        $path = $result['path'] ?? null;

        if (!$documento instanceof Documento || !is_string($path) || $path === '') {
            abort(404, DocumentService::MSG_ARQUIVO_INDISPONIVEL);
        }

        Logger::app('Documento baixado.', [
            'documento_id' => $documento->id,
            'negocio_id' => $negocioId,
            'conta_id' => Auth::contaId(),
            'usuario_id' => $usuario->id,
        ]);

        Response::download($path, $documento->nomeOriginal, $documento->mime);
    }

    public function destroy(Request $request, string $id, string $docId): void
    {
        $negocioId = $this->id($id, DocumentService::MSG_NEGOCIO_NAO_ENCONTRADO);
        $documentoId = $this->id($docId, DocumentService::MSG_NAO_ENCONTRADO);
        $usuario = Auth::requireUser();

        $result = $this->service->destroy(
            $documentoId,
            $negocioId,
            Auth::contaId(),
            $usuario
        );

        $this->responder($request, $result, $negocioId, 200);
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>,documento?:Documento} $result
     */
    private function responder(Request $request, array $result, int $negocioId, int $successStatus): never
    {
        if (($result['ok'] ?? false) === true) {
            $documento = $result['documento'] ?? null;

            if ($request->wantsJson()) {
                Response::json([
                    'ok' => true,
                    'data' => $documento instanceof Documento ? $documento->toArray() : [],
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
        return '/funil/negocios/' . $negocioId . '?aba=documentos#documentos';
    }

    private function statusFor(string $code): int
    {
        return match ($code) {
            'not_found' => 404,
            'forbidden' => 403,
            'erro' => 500,
            'validacao', 'ausente', 'tamanho', 'extensao', 'mime', 'upload' => 422,
            default => 422,
        };
    }

    private function id(string $value, string $message): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($id === false) {
            Logger::security('ID inválido em rota de documentos.', [
                'valor' => mb_substr($value, 0, 40, 'UTF-8'),
            ]);

            abort(404, $message);
        }

        return (int) $id;
    }
}
