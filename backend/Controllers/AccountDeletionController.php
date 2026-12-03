<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\AccountDeletionService;
use App\Services\AccountService;
use App\Services\AuthService;
use App\Support\Auth;
use App\Support\Cnpj;
use App\Support\Logger;
use App\Support\Navigation;

/**
 * Solicitação de exclusão da conta (LGPD) e página pública de confirmação.
 *
 * A rota POST não usa o middleware `trial`: uma conta bloqueada por trial ou
 * plano também pode solicitar a exclusão. A autorização de administrador é
 * refeita aqui, sempre a partir da sessão.
 */
final class AccountDeletionController
{
    private AccountDeletionService $service;

    private AccountService $accountService;

    private AuthService $auth;

    public function __construct(
        ?AccountDeletionService $service = null,
        ?AccountService $accountService = null,
        ?AuthService $auth = null
    ) {
        $this->service = $service ?? new AccountDeletionService();
        $this->accountService = $accountService ?? new AccountService();
        $this->auth = $auth ?? new AuthService();
    }

    public function request(Request $request): void
    {
        $usuario = Auth::user();

        if ($usuario === null) {
            abort(401, 'Sua sessão expirou. Faça login novamente.');
        }

        if (!$usuario->isAdmin()) {
            Logger::security('Tentativa de exclusão de conta por colaborador.', [
                'acao' => 'conta.exclusao_negada',
                'usuario_id' => $usuario->id,
                'conta_id' => $usuario->contaId,
                'ip' => $request->ip(),
            ]);

            $this->forbidden($request, AccountDeletionService::MSG_ADMIN);
        }

        // Somente estes dois campos chegam ao service (sem mass assignment).
        $result = $this->service->solicitar(
            $usuario,
            $request->input('senha'),
            $request->input('confirmacao'),
            $request->ip()
        );

        if (($result['ok'] ?? false) === true) {
            $this->auth->logout();
            Auth::set(null);

            Response::redirect('/conta/exclusao-solicitada', 303);
        }

        $code = (string) ($result['code'] ?? 'erro');
        $message = (string) ($result['message'] ?? AccountDeletionService::MSG_ERRO);
        $errors = is_array($result['errors'] ?? null) ? $result['errors'] : [];

        if ($code === 'forbidden') {
            $this->forbidden($request, $message);
        }

        if ($code === 'not_found') {
            abort(404, $message);
        }

        if ($code === 'rate_limited') {
            $retryAfter = max(1, (int) ($result['retry_after'] ?? AccountDeletionService::JANELA_SEGUNDOS));

            if (!$request->wantsJson() && !headers_sent()) {
                header('Retry-After: ' . (string) $retryAfter);
            }

            $this->respondError($request, 429, $code, $message, ['geral' => $message] + $errors, $retryAfter);
            return;
        }

        if ($code === 'conflict') {
            $this->respondError($request, 409, $code, $message, ['geral' => $message]);
            return;
        }

        $status = $code === 'validacao' ? 422 : 500;
        $this->respondError(
            $request,
            $status,
            $code,
            $message,
            $errors !== [] ? $errors : ['geral' => $message]
        );
    }

    /**
     * Página pública: a sessão já foi destruída e nenhum dado pessoal é exibido.
     */
    public function confirmed(Request $request): void
    {
        View::render('auth.conta-exclusao-solicitada', [
            'pageTitle' => 'Exclusão solicitada — Blue Box',
        ], 'auth');
    }

    /**
     * @param array<string, string> $errors
     */
    private function respondError(
        Request $request,
        int $status,
        string $code,
        string $message,
        array $errors,
        ?int $retryAfter = null
    ): void {
        if ($request->wantsJson()) {
            $payload = [
                'ok' => false,
                'error' => [
                    'code' => strtoupper($code),
                    'message' => $message,
                    'fields' => $errors,
                ],
                'csrf' => csrf_token(),
            ];

            if ($retryAfter !== null) {
                $payload['error']['retry_after'] = $retryAfter;
            }

            Response::json($payload, $status);
        }

        $this->renderAccountPage($status, $errors);
    }

    /**
     * @param array<string, string> $deletionErrors
     */
    private function renderAccountPage(int $status, array $deletionErrors): void
    {
        // Independência da TASK-07: sem a página de conta, a resposta continua
        // sendo o erro correto, sem depender do partial de exclusão.
        if (!is_file(BASE_PATH . '/frontend/pages/settings/conta.php')) {
            $mensagem = (string) ($deletionErrors['geral'] ?? '');
            if ($mensagem === '' && $deletionErrors !== []) {
                $mensagem = (string) reset($deletionErrors);
            }

            abort($status, $mensagem !== '' ? $mensagem : AccountDeletionService::MSG_ERRO);
        }

        $contaId = Auth::contaId();
        $conta = $this->accountService->conta($contaId);

        if ($conta === null) {
            abort(404, AccountService::MSG_CONTA);
        }

        $uso = $this->accountService->uso($contaId);
        $historico = $this->accountService->historico($contaId);

        http_response_code($status);

        View::render('settings.conta', [
            'pageTitle' => 'Dados da conta — Blue Box',
            'usuario' => Auth::requireUser(),
            'navItems' => Navigation::items(),
            'settingsItems' => Navigation::settings(),
            'conta' => $conta,
            'uso' => $uso,
            'historico' => $historico,
            'errors' => [],
            'form' => [
                'nome_empresa' => $conta->nomeEmpresa,
                'cnpj' => Cnpj::format($conta->cnpj),
                'segmento' => $conta->segmento,
                'cidade' => $conta->cidade,
                'uf' => $conta->uf,
            ],
            'deletionErrors' => $deletionErrors,
        ], 'app');
    }

    private function forbidden(Request $request, string $message): never
    {
        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => $message,
                ],
            ], 403);
        }

        abort(403, $message);
    }
}
