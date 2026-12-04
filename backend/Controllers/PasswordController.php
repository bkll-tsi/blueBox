<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\PasswordResetService;
use App\Support\Flash;
use App\Support\Str;
use App\Validation\EmailValidator;

/**
 * Recuperação e redefinição de senha por código de 6 dígitos.
 */
final class PasswordController
{
    private PasswordResetService $service;

    public function __construct(?PasswordResetService $service = null)
    {
        $this->service = $service ?? new PasswordResetService();
    }

    public function showRequest(Request $request): void
    {
        $this->renderRequest([
            'pageTitle' => 'Recuperar senha — Blue Box',
            'errors' => [],
            'old' => [],
        ]);
    }

    public function sendCode(Request $request): void
    {
        $email = EmailValidator::normalize((string) $request->input('email', ''));

        if (!EmailValidator::validate($email)) {
            $this->failRequestValidation($request, [
                'email' => 'Informe um e-mail válido.',
            ], ['email' => $email]);
            return;
        }

        $this->requestCode($email, $request, ['email' => $email], false);
    }

    public function resendCode(Request $request): void
    {
        $email = (string) ($_SESSION['recuperar_email'] ?? '');

        if ($email === '' || !EmailValidator::validate($email)) {
            Flash::error('Sua sessão expirou. Solicite um novo código.');
            Response::redirect('/recuperar-senha');
        }

        $this->requestCode($email, $request, [], true);
    }

    public function showReset(Request $request): void
    {
        $tinhaSessaoReset = isset($_SESSION['reset']);
        $reset = $this->service->obterSessaoReset();

        if ($reset !== null) {
            $this->renderReset([
                'pageTitle' => 'Criar nova senha — Blue Box',
                'stage' => 'senha',
                'errors' => [],
                'emailMasked' => $this->emailMasked(),
            ]);
            return;
        }

        $errors = [];

        if ($tinhaSessaoReset) {
            $errors['geral'] = 'Sua sessão expirou. Solicite um novo código.';
        }

        $this->renderReset([
            'pageTitle' => 'Redefinir senha — Blue Box',
            'stage' => 'codigo',
            'errors' => $errors,
            'emailMasked' => $this->emailMasked(),
        ]);
    }

    public function showSuccess(Request $request): void
    {
        if (empty($_SESSION['senha_redefinida'])) {
            Response::redirect('/login');
        }

        unset($_SESSION['senha_redefinida']);

        View::render('auth/senha-redefinida', [
            'pageTitle' => 'Senha redefinida — Blue Box',
        ], 'auth');
    }

    public function verifyCode(Request $request): void
    {
        if ($this->service->obterSessaoReset() !== null) {
            Response::redirect('/redefinir-senha');
        }

        $email = (string) ($_SESSION['recuperar_email'] ?? '');
        $codigo = $this->codeFrom($request->input('codigo'));

        if ($email === '' || !EmailValidator::validate($email)) {
            $this->failResetValidation($request, [
                'geral' => 'Sua sessão expirou. Solicite um novo código.',
            ]);
            return;
        }

        if (strlen($codigo) !== 6) {
            $this->failResetValidation($request, [
                'codigo' => 'Código inválido ou expirado.',
            ]);
            return;
        }

        $usuarioId = $this->service->usuarioIdPorEmail($email);

        if ($usuarioId <= 0) {
            // Mesmo custo aproximado do fluxo com e-mail existente.
            hash('sha256', $codigo);
            $this->failResetValidation($request, [
                'codigo' => 'Código inválido ou expirado.',
            ]);
            return;
        }

        $result = $this->service->validar((string) $usuarioId, $codigo, $request->ip());

        if (($result['ok'] ?? false) !== true) {
            $this->failResetValidation($request, [
                'codigo' => 'Código inválido ou expirado.',
            ]);
            return;
        }

        $_SESSION['recuperar_email_masked'] = Str::maskEmail($email);

        Response::redirect('/redefinir-senha');
    }

    public function reset(Request $request): void
    {
        $reset = $this->service->obterSessaoReset();

        if ($reset === null) {
            if ($request->wantsJson()) {
                Response::json([
                    'ok' => false,
                    'error' => [
                        'code' => 'PASSWORD_RESET_SESSION_EXPIRED',
                        'message' => 'Sua sessão expirou. Solicite um novo código.',
                    ],
                ], 403);
            }

            $this->renderReset([
                'pageTitle' => 'Redefinir senha — Blue Box',
                'stage' => 'codigo',
                'errors' => ['geral' => 'Sua sessão expirou. Solicite um novo código.'],
                'emailMasked' => $this->emailMasked(),
            ], 403);
            return;
        }

        $senha = (string) $request->input('nova_senha', '');
        $confirmacao = (string) $request->input('nova_senha_confirmacao', '');

        if ($senha !== $confirmacao) {
            $this->failNewPassword($request, [
                'nova_senha_confirmacao' => 'As senhas não conferem.',
            ]);
            return;
        }

        $usuarioId = (int) $reset['usuario_id'];
        $result = $this->service->redefinir($usuarioId, (int) $reset['codigo_id'], $senha);

        if (($result['ok'] ?? false) !== true) {
            $errors = (array) ($result['errors'] ?? []);
            $errors = $errors === [] ? [
                'geral' => 'Não foi possível redefinir a senha. Tente novamente.',
            ] : $errors;

            $general = (string) ($errors['geral'] ?? '');

            // Código/sessão inválidos: volta para a etapa do código.
            if ($general !== '' && !str_contains($general, 'Não foi possível redefinir')) {
                $this->failResetValidation($request, ['geral' => $general]);
                return;
            }

            $this->failNewPassword($request, $errors);
            return;
        }

        unset($_SESSION['recuperar_email'], $_SESSION['recuperar_email_masked']);

        // Se a mesma pessoa estava logada neste navegador, encerra a sessão local.
        if ((int) ($_SESSION['uid'] ?? 0) === $usuarioId) {
            unset(
                $_SESSION['uid'],
                $_SESSION['conta_id'],
                $_SESSION['session_version'],
                $_SESSION['last_activity'],
                $_SESSION['created_at']
            );
        }

        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        $message = 'Senha redefinida com sucesso. Entre com a nova senha.';

        if ($request->wantsJson()) {
            Response::json([
                'ok' => true,
                'message' => $message,
                'redirect' => url('/login'),
            ]);
        }

        $_SESSION['senha_redefinida'] = true;
        Response::redirect('/senha-redefinida');
    }

    private function codeFrom(mixed $value): string
    {
        if (is_array($value)) {
            $value = implode('', array_map(
                static fn ($part): string => Str::digits((string) $part),
                $value
            ));
        }

        return Str::digits((string) $value);
    }

    private function emailMasked(): string
    {
        $masked = $_SESSION['recuperar_email_masked'] ?? '';

        return is_string($masked) ? $masked : '';
    }

    /**
     * Envia (ou reenvia) um código para o e-mail já validado.
     *
     * @param array<string, mixed> $old
     */
    private function requestCode(string $email, Request $request, array $old, bool $fromResend): void
    {
        $email = EmailValidator::normalize($email);
        $result = $this->service->solicitar($email, $request->ip());

        if (($result['ok'] ?? false) !== true) {
            $retryAfter = max(1, (int) ($result['retry_after'] ?? PasswordResetService::REQUEST_WINDOW));
            $message = 'Muitas solicitações. Tente novamente mais tarde.';

            header('Retry-After: ' . $retryAfter);

            if ($request->wantsJson()) {
                Response::json([
                    'ok' => false,
                    'error' => [
                        'code' => 'RATE_LIMITED',
                        'message' => $message,
                        'retry_after' => $retryAfter,
                    ],
                ], 429);
            }

            if ($fromResend) {
                $this->renderReset([
                    'pageTitle' => 'Redefinir senha — Blue Box',
                    'stage' => 'codigo',
                    'errors' => ['geral' => $message],
                    'emailMasked' => $this->emailMasked(),
                ], 429);
                return;
            }

            $this->renderRequest([
                'pageTitle' => 'Recuperar senha — Blue Box',
                'errors' => ['geral' => $message],
                'old' => $old,
            ], 429);
            return;
        }

        $eligible = (bool) ($result['eligible'] ?? true);
        $sent = (bool) ($result['sent'] ?? false);

        if ($eligible && !$sent) {
            $message = 'Não foi possível enviar o código agora. Tente novamente em instantes.';

            if ($request->wantsJson()) {
                Response::json([
                    'ok' => false,
                    'error' => [
                        'code' => 'EMAIL_DELIVERY_FAILED',
                        'message' => $message,
                    ],
                ], 503);
            }

            if ($fromResend) {
                $this->renderReset([
                    'pageTitle' => 'Redefinir senha — Blue Box',
                    'stage' => 'codigo',
                    'errors' => ['geral' => $message],
                    'emailMasked' => $this->emailMasked(),
                ], 503);
                return;
            }

            $this->renderRequest([
                'pageTitle' => 'Recuperar senha — Blue Box',
                'errors' => ['geral' => $message],
                'old' => $old,
            ], 503);
            return;
        }

        $_SESSION['recuperar_email'] = $email;
        $_SESSION['recuperar_email_masked'] = Str::maskEmail($email);
        $this->service->limparSessaoReset();

        $message = 'Se o e-mail existir, enviamos um código.';
        Flash::success($message);

        if ($request->wantsJson()) {
            Response::json([
                'ok' => true,
                'message' => $message,
                'redirect' => url('/redefinir-senha'),
            ]);
        }

        Response::redirect('/redefinir-senha');
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     */
    private function failRequestValidation(Request $request, array $errors, array $old): void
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

        $this->renderRequest([
            'pageTitle' => 'Recuperar senha — Blue Box',
            'errors' => $errors,
            'old' => $old,
        ], 422);
    }

    /**
     * @param array<string, string> $errors
     */
    private function failResetValidation(Request $request, array $errors): void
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

        $this->renderReset([
            'pageTitle' => 'Redefinir senha — Blue Box',
            'stage' => 'codigo',
            'errors' => $errors,
            'emailMasked' => $this->emailMasked(),
        ], 422);
    }

    /**
     * @param array<string, string> $errors
     */
    private function failNewPassword(Request $request, array $errors): void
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

        $this->renderReset([
            'pageTitle' => 'Criar nova senha — Blue Box',
            'stage' => 'senha',
            'errors' => $errors,
            'emailMasked' => $this->emailMasked(),
        ], 422);
    }

    /** @param array<string, mixed> $data */
    private function renderRequest(array $data, int $status = 200): void
    {
        http_response_code($status);
        View::render('auth/recuperar-senha', $data + [
            'pageTitle' => 'Recuperar senha — Blue Box',
            'errors' => [],
            'old' => [],
        ], 'auth');
    }

    /** @param array<string, mixed> $data */
    private function renderReset(array $data, int $status = 200): void
    {
        http_response_code($status);
        View::render('auth/redefinir-senha', $data + [
            'pageTitle' => 'Redefinir senha — Blue Box',
            'stage' => 'codigo',
            'errors' => [],
            'emailMasked' => '',
        ], 'auth');
    }
}
