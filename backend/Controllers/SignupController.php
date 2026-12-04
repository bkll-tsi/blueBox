<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Usuario;
use App\Services\SignupService;
use App\Support\Flash;
use App\Support\Str;

/**
 * Cadastro em 3 etapas: responsável → empresa → confirmação de e-mail.
 */
final class SignupController
{
    private SignupService $service;

    public function __construct(?SignupService $service = null)
    {
        $this->service = $service ?? new SignupService();
    }

    public function step1(Request $request): void
    {
        $session = $this->signup();
        unset($_SESSION['signup_success']);

        $old = (array) ($session['step1'] ?? []);
        unset($old['senha_hash']);

        $this->render('auth/cadastro-1', [
            'pageTitle' => 'Criar conta — Blue Box',
            'step' => 1,
            'errors' => [],
            'old' => $old,
        ]);
    }

    public function storeStep1(Request $request): void
    {
        $result = $this->service->prepareStep1($request->all());

        if (!$result['ok']) {
            $this->renderValidation('auth/cadastro-1', [
                'pageTitle' => 'Criar conta — Blue Box',
                'step' => 1,
                'old' => $result['data'],
            ], $result['errors'], $request);
            return;
        }

        unset($_SESSION['signup_success']);
        $_SESSION['signup'] = [
            'step1' => $result['data'],
            'step2' => [],
            'usuario_id' => null,
            'conta_id' => null,
            'email' => $result['data']['email'],
        ];

        Response::redirect('/cadastro/empresa');
    }

    public function step2(Request $request): void
    {
        $session = $this->signup();

        if (!isset($session['step1']['senha_hash'])) {
            Flash::error('Preencha os dados do responsável para continuar.');
            Response::redirect('/cadastro/responsavel');
        }

        $this->render('auth/cadastro-2', [
            'pageTitle' => 'Dados da empresa — Blue Box',
            'step' => 2,
            'errors' => [],
            'old' => (array) ($session['step2'] ?? []),
        ]);
    }

    public function storeStep2(Request $request): void
    {
        $session = $this->signup();

        if (!isset($session['step1']['senha_hash'])) {
            Flash::error('Sua sessão de cadastro expirou. Comece novamente.');
            Response::redirect('/cadastro/responsavel');
        }

        $input = $request->all();
        $result = $this->service->createAccount((array) $session['step1'], $input, $request->ip());

        if (!$result['ok']) {
            $old = $this->service->normalizeStep2($input);
            $_SESSION['signup']['step2'] = $old;

            $errors = $result['errors'];
            if (isset($errors['email'])) {
                $errors['geral'] = $errors['geral'] ?? $errors['email'];
                unset($errors['email']);
            }

            $this->renderValidation('auth/cadastro-2', [
                'pageTitle' => 'Dados da empresa — Blue Box',
                'step' => 2,
                'old' => $old,
            ], $errors, $request);
            return;
        }

        $empresa = $this->service->normalizeStep2($input);
        $_SESSION['signup']['usuario_id'] = (int) $result['usuario_id'];
        $_SESSION['signup']['conta_id'] = (int) $result['conta_id'];
        $_SESSION['signup']['email'] = (string) ($session['step1']['email'] ?? '');
        $_SESSION['signup']['empresa_nome'] = (string) ($empresa['nome_empresa'] ?? '');
        $_SESSION['signup']['empresa_porte'] = (string) ($empresa['porte'] ?? '');
        $_SESSION['signup']['email_sent'] = (bool) ($result['email_sent'] ?? false);
        $_SESSION['signup']['step2'] = [];

        Response::redirect('/cadastro/confirmar');
    }

    public function step3(Request $request): void
    {
        $usuario = $this->pendingUserOrRedirect();

        $this->render('auth/cadastro-3', [
            'pageTitle' => 'Confirme seu e-mail — Blue Box',
            'step' => 3,
            'errors' => [],
            'email' => $usuario->email,
            'emailMasked' => Str::maskEmail($usuario->email),
            'emailSent' => (bool) ($_SESSION['signup']['email_sent'] ?? true),
            'old' => [],
        ]);
    }

    public function confirm(Request $request): void
    {
        $usuario = $this->pendingUserOrRedirect();
        $usuarioId = $usuario->id;

        $codigo = $request->input('codigo');
        if (is_array($codigo)) {
            $codigo = implode('', array_map(static fn ($part) => Str::digits((string) $part), $codigo));
        }
        $codigo = Str::digits((string) $codigo);

        $errors = [];
        if (strlen($codigo) !== 6) {
            $errors['codigo'] = 'Código inválido ou expirado.';
        }

        if ($errors !== []) {
            $this->renderValidation('auth/cadastro-3', [
                'pageTitle' => 'Confirme seu e-mail — Blue Box',
                'step' => 3,
                'email' => $usuario->email,
                'emailMasked' => Str::maskEmail($usuario->email),
                'emailSent' => (bool) ($_SESSION['signup']['email_sent'] ?? true),
                'old' => [],
            ], $errors, $request);
            return;
        }

        $result = $this->service->confirm($usuarioId, $codigo);

        if (!$result['ok']) {
            if (($result['error'] ?? '') === 'not_pending') {
                Flash::error('Este cadastro já foi confirmado. Faça login para continuar.');
                Response::redirect('/login');
            }

            $this->renderValidation('auth/cadastro-3', [
                'pageTitle' => 'Confirme seu e-mail — Blue Box',
                'step' => 3,
                'email' => $usuario->email,
                'emailMasked' => Str::maskEmail($usuario->email),
                'emailSent' => (bool) ($_SESSION['signup']['email_sent'] ?? true),
                'old' => [],
            ], ['codigo' => 'Código inválido ou expirado.'], $request);
            return;
        }

        $email = $usuario->email;
        $empresaNome = (string) ($_SESSION['signup']['empresa_nome'] ?? '');
        $empresaPorte = (string) ($_SESSION['signup']['empresa_porte'] ?? '');
        unset($_SESSION['signup']);
        $_SESSION['signup_success'] = [
            'email' => $email,
            'empresa_nome' => $empresaNome,
            'empresa_porte' => $empresaPorte,
        ];

        Response::redirect('/cadastro/sucesso');
    }

    public function resendCode(Request $request): void
    {
        $session = $this->signup();
        $usuarioId = (int) ($session['usuario_id'] ?? 0);

        if ($usuarioId <= 0) {
            Flash::error('Sua sessão de cadastro expirou. Comece novamente.');
            Response::redirect('/cadastro/responsavel');
        }

        $result = $this->service->reenviarCodigo($usuarioId, $request->ip());

        if (($result['reason'] ?? '') !== 'rate_limited') {
            $_SESSION['signup']['email_sent'] = (bool) ($result['sent'] ?? false);
        }

        if (($result['reason'] ?? '') === 'rate_limited') {
            Flash::error('Você atingiu o limite de reenvios diários. Tente novamente amanhã.');
        } elseif (($result['sent'] ?? false) === true) {
            if ($this->isLogMailDriver()) {
                Flash::info('Novo código gerado no modo local. Abra storage/logs/mail.log para copiá-lo.');
            } else {
                Flash::success('Se o cadastro estiver pendente, enviamos um novo código para o seu e-mail.');
            }
        } else {
            Flash::warning('Não foi possível enviar o e-mail agora. Tente novamente em instantes.');
        }

        Response::redirect('/cadastro/confirmar');
    }

    public function success(Request $request): void
    {
        $success = $_SESSION['signup_success'] ?? null;

        if (!is_array($success) || !isset($success['email'])) {
            Flash::error('Conclua o cadastro para acessar esta página.');
            Response::redirect('/cadastro/responsavel');
        }

        $this->render('auth/cadastro-sucesso', [
            'pageTitle' => 'Conta criada — Blue Box',
            'email' => (string) $success['email'],
            'empresaNome' => (string) ($success['empresa_nome'] ?? ''),
            'empresaPorte' => (string) ($success['empresa_porte'] ?? ''),
            'trialDays' => (int) config('app.trial_days', 14),
        ]);
    }

    private function isLogMailDriver(): bool
    {
        return strtolower(trim((string) config('mail.driver', 'log'))) === 'log';
    }

    /** @return array<string, mixed> */
    private function signup(): array
    {
        $session = $_SESSION['signup'] ?? [];

        return is_array($session) ? $session : [];
    }

    private function pendingUserOrRedirect(): Usuario
    {
        $session = $this->signup();
        $usuarioId = (int) ($session['usuario_id'] ?? 0);

        if ($usuarioId <= 0) {
            Flash::error('Confirme o cadastro do responsável para continuar.');
            Response::redirect('/cadastro/responsavel');
        }

        $usuario = $this->service->pendingUser($usuarioId);

        if ($usuario === null) {
            unset($_SESSION['signup']);
            Flash::error('Sua sessão de cadastro expirou. Comece novamente.');
            Response::redirect('/cadastro/responsavel');
        }

        if (!$usuario->status->isPendente()) {
            unset($_SESSION['signup']);
            Flash::error('Este cadastro já foi concluído. Faça login para continuar.');
            Response::redirect('/login');
        }

        return $usuario;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $errors
     */
    private function renderValidation(string $page, array $data, array $errors, Request $request): void
    {
        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Verifique os campos destacados.',
                    'fields' => $errors,
                ],
                'csrf' => csrf_token(),
            ], 422);
        }

        // Erros gerais são exibidos como helper text pela própria página.
        $viewErrors = $errors;

        http_response_code(422);
        $this->render($page, $data + ['errors' => $viewErrors]);
    }

    /** @param array<string, mixed> $data */
    private function render(string $page, array $data): void
    {
        View::render($page, $data, 'auth');
    }
}
