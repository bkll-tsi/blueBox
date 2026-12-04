<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Usuario;
use App\Services\AuthService;
use App\Services\RememberMeService;
use App\Support\Logger;
use App\Validation\EmailValidator;
use Throwable;

/**
 * Login, logout e sessão autenticada.
 */
final class AuthController
{
    private AuthService $service;

    public function __construct(?AuthService $service = null)
    {
        $this->service = $service ?? new AuthService();
    }

    public function showLogin(Request $request): void
    {
        $redirectTo = AuthService::redirectToSeguro(
            is_string($request->query('redirect_to')) ? (string) $request->query('redirect_to') : null
        );

        if (!empty($_SESSION['uid'])) {
            Response::redirect($redirectTo ?? '/painel');
        }

        $this->renderLogin([
            'redirectTo' => $redirectTo,
        ]);
    }

    public function login(Request $request): void
    {
        $email = EmailValidator::normalize((string) $request->input('email', ''));
        $senha = (string) $request->input('senha', '');
        $remember = (string) $request->input('remember', '') === '1';
        $redirectTo = AuthService::redirectToSeguro(
            is_string($request->input('redirect_to')) ? (string) $request->input('redirect_to') : null
        );

        $errors = $this->validate($email, $senha);

        if ($errors !== []) {
            $this->failValidation($request, $errors, [
                'redirectTo' => $redirectTo,
                'old' => ['email' => $email, 'remember' => $remember],
            ]);
            return;
        }

        $result = $this->service->attempt($email, $senha, $redirectTo, $request->ip());

        if (!$result->ok || $result->usuario === null) {
            $codigo = $result->codigo ?? 'invalid';
            $message = $result->erro ?? 'E-mail ou senha incorretos.';

            if ($codigo === 'inactive') {
                $this->fail($request, 'ACCOUNT_INACTIVE', $message, 403, [
                    'redirectTo' => $redirectTo,
                    'old' => ['email' => $email, 'remember' => $remember],
                ]);
                return;
            }

            if ($codigo === 'rate_limited') {
                $retryAfter = max(1, $result->retryAfter ?? AuthService::LIMIT_WINDOW);
                header('Retry-After: ' . $retryAfter);

                $this->fail($request, 'RATE_LIMITED', $message, 429, [
                    'redirectTo' => $redirectTo,
                    'old' => ['email' => $email, 'remember' => $remember],
                ], ['retry_after' => $retryAfter]);
                return;
            }

            $this->fail($request, 'VALIDATION_ERROR', $message, 422, [
                'redirectTo' => $redirectTo,
                'old' => ['email' => $email, 'remember' => $remember],
                'emailPending' => $codigo === 'email_pending',
            ]);
            return;
        }

        $this->service->loginSession($result->usuario);
        $this->updateRememberToken($remember, $result->usuario, $request);
        $destino = $result->destino ?? '/painel';

        if ($request->wantsJson()) {
            Response::json([
                'ok' => true,
                'redirect' => url($destino),
            ]);
        }

        Response::redirect($destino);
    }

    public function logout(Request $request): void
    {
        $this->service->logout();

        Response::redirect('/login');
    }

    private function updateRememberToken(bool $remember, Usuario $usuario, Request $request): void
    {
        try {
            $rememberService = new RememberMeService();

            if ($remember) {
                $rememberService->issue(
                    $usuario,
                    $request->ip(),
                    is_string($_SERVER['HTTP_USER_AGENT'] ?? null) ? $_SERVER['HTTP_USER_AGENT'] : null
                );
                return;
            }

            $rememberService->revokeCurrent();
        } catch (Throwable $e) {
            Logger::app('Falha ao atualizar token de lembrar-me.', [
                'usuario_id' => $usuario->id,
                'erro' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    private function validate(string $email, string $senha): array
    {
        $errors = [];

        if (!EmailValidator::validate($email)) {
            $errors['email'] = 'Informe um e-mail válido.';
        }

        $length = mb_strlen($senha, 'UTF-8');
        if ($senha === '' || $length < 1 || $length > 128) {
            $errors['senha'] = 'Informe sua senha.';
        }

        return $errors;
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $data
     */
    private function failValidation(Request $request, array $errors, array $data): void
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

        http_response_code(422);
        $this->renderLogin($data + [
            'errors' => $errors,
            'emailPending' => false,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $extra
     */
    private function fail(Request $request, string $code, string $message, int $status, array $data, array $extra = []): void
    {
        if ($request->wantsJson()) {
            $error = [
                'code' => $code,
                'message' => $message,
            ];

            if (isset($extra['retry_after'])) {
                $error['retry_after'] = (int) $extra['retry_after'];
            }

            Response::json(['ok' => false, 'error' => $error], $status);
        }

        http_response_code($status);
        $this->renderLogin($data + [
            'errors' => ['geral' => $message],
            'emailPending' => (bool) ($data['emailPending'] ?? false),
        ]);
    }

    /** @param array<string, mixed> $data */
    private function renderLogin(array $data): void
    {
        View::render('auth/login', $data + [
            'pageTitle' => 'Entrar — Blue Box',
            'errors' => [],
            'old' => [],
            'redirectTo' => null,
            'emailPending' => false,
        ], 'auth');
    }
}
