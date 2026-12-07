<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Middleware\SessionMiddleware;
use App\Models\Convite;
use App\Repositories\UsuarioRepository;
use App\Services\InviteAcceptanceService;
use App\Support\Flash;
use App\Support\Logger;
use App\Support\RateLimit;
use App\Support\Str;

/**
 * Página pública de aceite de convite.
 */
final class InviteController
{
    private const RATE_LIMIT = 10;
    private const RATE_WINDOW = 900;

    private InviteAcceptanceService $service;

    public function __construct(?InviteAcceptanceService $service = null)
    {
        $this->service = $service ?? new InviteAcceptanceService();
    }

    public function show(Request $request, string $token): void
    {
        if ($this->limitado($request)) {
            return;
        }

        $consulta = $this->service->consultar($token);
        $convite = ($consulta['convite'] ?? null) instanceof Convite ? $consulta['convite'] : null;

        if (($consulta['code'] ?? '') === 'invalido' || $convite === null) {
            $this->naoEncontrado($request);
        }

        $this->render($request, $token, $convite, (string) $consulta['code'], [], [], 200);
    }

    public function accept(Request $request, string $token): void
    {
        if ($this->limitado($request)) {
            return;
        }

        $dados = [
            'nome' => $request->input('nome', ''),
            'sobrenome' => $request->input('sobrenome', ''),
            'whatsapp' => $request->input('whatsapp', ''),
            'senha' => (string) $request->input('senha', ''),
            'senha_confirmacao' => (string) $request->input('senha_confirmacao', ''),
            'termos' => $request->input('termos'),
        ];

        $result = $this->service->accept($token, $dados, $request->ip());
        $code = (string) ($result['code'] ?? 'invalido');
        $convite = ($result['convite'] ?? null) instanceof Convite ? $result['convite'] : null;

        if (($result['ok'] ?? false) === true) {
            $this->entrar((int) ($result['usuario_id'] ?? 0), $request);
            return;
        }

        if ($code === 'invalido' || $convite === null) {
            $this->naoEncontrado($request);
        }

        $errors = is_array($result['errors'] ?? null) ? $result['errors'] : [];

        // Limite, e-mail e validação devolvem o formulário. Os demais estados não têm form.
        if ($code === 'validacao' || $code === 'limite' || $code === 'email_ativo') {
            if ($code !== 'validacao') {
                $errors['geral'] = (string) ($result['message'] ?? '');
            }
            $code = 'valido';
        }

        $this->render($request, $token, $convite, $code, $errors, $this->old($dados), 422);
    }

    private function entrar(int $usuarioId, Request $request): void
    {
        $usuario = (new UsuarioRepository())->findById($usuarioId);

        if ($usuario === null || !$usuario->podeAutenticar()) {
            Logger::app('Convite aceito sem sessão autenticável.', ['usuario_id' => $usuarioId]);
            Flash::error('Convite aceito, mas não foi possível iniciar a sessão. Entre com seu e-mail.');

            if ($request->wantsJson()) {
                Response::json([
                    'ok' => true,
                    'message' => 'Convite aceito. Entre com seu e-mail.',
                    'redirect' => url('/login'),
                ]);
            }

            Response::redirect('/login');
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            SessionMiddleware::start();
        }

        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        $now = time();
        $_SESSION['uid'] = $usuario->id;
        $_SESSION['conta_id'] = $usuario->contaId;
        $_SESSION['session_version'] = $usuario->sessionVersion;
        $_SESSION['last_activity'] = $now;
        $_SESSION['created_at'] = $now;
        $_SESSION['__last_activity'] = $now;
        $_SESSION['__created_at'] = $now;
        $_SESSION['__last_regeneration'] = $now;
        unset($_SESSION['_csrf']);

        try {
            (new UsuarioRepository())->touchLastAccess($usuario->id);
        } catch (\Throwable $e) {
            Logger::app('Falha ao atualizar último acesso após convite.', ['erro' => $e->getMessage()]);
        }

        Flash::success('Convite aceito. Bem-vindo ao Blue Box.');

        if ($request->wantsJson()) {
            Response::json([
                'ok' => true,
                'message' => 'Convite aceito.',
                'redirect' => url('/painel'),
            ]);
        }

        Response::redirect('/painel');
    }

    /**
     * @param array<string, mixed> $dados
     * @return array<string, mixed>
     */
    private function old(array $dados): array
    {
        return [
            'nome' => Str::collapseSpaces((string) ($dados['nome'] ?? '')),
            'sobrenome' => Str::collapseSpaces((string) ($dados['sobrenome'] ?? '')),
            'whatsapp' => Str::digits((string) ($dados['whatsapp'] ?? '')),
            'termos' => $dados['termos'] ?? null,
        ];
    }

    private function limitado(Request $request): bool
    {
        $ip = $request->ip();
        $rate = RateLimit::hit('convite:' . $ip, self::RATE_LIMIT, self::RATE_WINDOW);

        if ($rate['allowed']) {
            return false;
        }

        $retryAfter = max(1, (int) $rate['retry_after']);
        Logger::security('Rate limit de convite por IP atingido.', [
            'ip' => $ip,
            'limite' => self::RATE_LIMIT,
        ]);

        if (!headers_sent()) {
            header('Retry-After: ' . $retryAfter);
        }

        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => 'RATE_LIMITED',
                    'message' => 'Muitas tentativas. Tente novamente em 15 minutos.',
                    'retry_after' => $retryAfter,
                ],
            ], 429);
        }

        http_response_code(429);
        View::render('auth/convite', [
            'pageTitle' => 'Muitas tentativas — Blue Box',
            'estado' => 'limite_taxa',
            'empresa' => '',
            'email' => '',
            'nomeConvite' => '',
            'expiraEm' => '',
            'token' => '',
            'errors' => ['geral' => 'Muitas tentativas. Tente novamente em 15 minutos.'],
            'old' => [],
        ], 'auth');

        return true;
    }

    private function naoEncontrado(Request $request): never
    {
        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => InviteAcceptanceService::MSG_TOKEN,
                ],
            ], 404);
        }

        abort(404, InviteAcceptanceService::MSG_TOKEN);
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     */
    private function render(
        Request $request,
        string $token,
        Convite $convite,
        string $estado,
        array $errors,
        array $old,
        int $status
    ): void {
        if ($request->wantsJson() && $status !== 200) {
            $mensagem = (string) ($errors['geral'] ?? '');
            if ($mensagem === '') {
                $mensagem = (string) (reset($errors) ?: $this->mensagemEstado($estado));
            }

            Response::json([
                'ok' => false,
                'error' => [
                    'code' => $estado === 'valido' ? 'VALIDATION_ERROR' : strtoupper($estado),
                    'message' => $mensagem,
                    'fields' => $errors,
                ],
                'csrf' => csrf_token(),
            ], $status);
        }

        if ($status !== 200) {
            http_response_code($status);
        }

        View::render('auth/convite', [
            'pageTitle' => $this->titulo($estado),
            'estado' => $estado,
            'empresa' => $convite->conta?->nomeEmpresa ?? '',
            'email' => $convite->email,
            'nomeConvite' => $convite->nome ?? '',
            'expiraEm' => $convite->expiraEm->format('Y-m-d H:i:s'),
            'token' => $token,
            'errors' => $errors,
            'old' => $old,
        ], 'auth');
    }

    private function titulo(string $estado): string
    {
        return match ($estado) {
            'expirado' => 'Convite expirado — Blue Box',
            'cancelado' => 'Convite cancelado — Blue Box',
            'aceito', 'indisponivel' => 'Convite indisponível — Blue Box',
            default => 'Aceitar convite — Blue Box',
        };
    }

    private function mensagemEstado(string $estado): string
    {
        return match ($estado) {
            'expirado' => 'Este convite expirou.',
            'cancelado' => 'Este convite foi cancelado.',
            'aceito' => 'Este convite não está mais disponível.',
            'limite_taxa' => 'Muitas tentativas. Tente novamente em 15 minutos.',
            default => 'Este convite não está mais disponível.',
        };
    }
}
