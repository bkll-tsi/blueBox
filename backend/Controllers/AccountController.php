<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\AccountService;
use App\Support\Auth;
use App\Support\Cnpj;
use App\Support\Flash;
use App\Support\Logger;
use App\Support\Navigation;

/**
 * Dados cadastrais, status da conta e alteração de porte (TASK-07).
 */
final class AccountController
{
    private AccountService $service;

    public function __construct(?AccountService $service = null)
    {
        $this->service = $service ?? new AccountService();
    }

    public function index(Request $request): void
    {
        $this->assertAdmin($request);
        $this->render($request);
    }

    public function update(Request $request): void
    {
        $this->assertAdmin($request);

        // Mass assignment: somente estes campos chegam ao service.
        $input = [
            'nome_empresa' => $this->stringInput($request->input('nome_empresa')),
            'cnpj' => $this->stringInput($request->input('cnpj')),
            'segmento' => $this->stringInput($request->input('segmento')),
            'cidade' => $this->stringInput($request->input('cidade')),
            'uf' => $this->stringInput($request->input('uf')),
        ];

        $result = $this->service->atualizarDados(Auth::contaId(), $input, Auth::id(), $request->ip());

        if (($result['ok'] ?? false) === true) {
            Flash::success((string) $result['message']);
            Response::redirect('/configuracoes/conta');
        }

        if ((string) ($result['code'] ?? '') === 'not_found') {
            abort(404, (string) $result['message']);
        }

        $this->render(
            $request,
            is_array($result['errors'] ?? null) ? $result['errors'] : [],
            [
                'nome_empresa' => $input['nome_empresa'],
                'cnpj' => Cnpj::format($input['cnpj']),
                'segmento' => $input['segmento'],
                'cidade' => $input['cidade'],
                'uf' => $input['uf'],
            ],
            422
        );
    }

    public function changePorte(Request $request): void
    {
        $this->assertAdmin($request);

        $result = $this->service->alterarPorte(
            Auth::contaId(),
            $this->stringInput($request->input('porte')),
            $this->boolInput($request->input('revalida_dados')),
            $this->boolInput($request->input('revalida_fiscal')),
            $this->boolInput($request->input('revalida_faturamento')),
            Auth::id(),
            $request->ip()
        );

        if (($result['ok'] ?? false) === true) {
            Flash::success((string) $result['message']);
            Response::redirect('/configuracoes/conta');
        }

        $code = (string) ($result['code'] ?? '');

        if ($code === 'not_found') {
            abort(404, (string) $result['message']);
        }

        $status = $code === 'limite' ? 409 : 422;

        $this->render(
            $request,
            is_array($result['errors'] ?? null) ? $result['errors'] : [],
            null,
            $status
        );
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, string>|null $form
     */
    private function render(Request $request, array $errors = [], ?array $form = null, int $status = 200): void
    {
        $contaId = Auth::contaId();
        $conta = $this->service->conta($contaId);

        if ($conta === null) {
            abort(404, AccountService::MSG_CONTA);
        }

        $uso = $this->service->uso($contaId);
        $historico = $this->service->historico($contaId);

        if ($status !== 200) {
            http_response_code($status);
        }

        View::render('settings.conta', [
            'pageTitle' => 'Dados da conta — Blue Box',
            'usuario' => Auth::requireUser(),
            'navItems' => Navigation::items(),
            'settingsItems' => Navigation::settings(),
            'conta' => $conta,
            'uso' => $uso,
            'historico' => $historico,
            'errors' => $errors,
            'form' => $form ?? [
                'nome_empresa' => $conta->nomeEmpresa,
                'cnpj' => Cnpj::format($conta->cnpj),
                'segmento' => $conta->segmento,
                'cidade' => $conta->cidade,
                'uf' => $conta->uf,
            ],
        ], 'app');
    }

    private function stringInput(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    private function boolInput(mixed $value): bool
    {
        return $value === true
            || $value === 1
            || $value === '1'
            || $value === 'on'
            || $value === 'true';
    }

    private function assertAdmin(Request $request): void
    {
        if (Auth::isAdmin()) {
            return;
        }

        $usuario = Auth::user();

        Logger::security('Acesso negado aos dados da conta.', [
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
                    'message' => 'Acesso restrito ao administrador.',
                ],
            ], 403);
        }

        abort(403, 'Acesso restrito ao administrador.');
    }
}
