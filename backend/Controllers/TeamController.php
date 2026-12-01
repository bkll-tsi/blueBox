<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\DTO\TeamMember;
use App\Services\TeamService;
use App\Support\Auth;
use App\Support\Flash;
use App\Support\Logger;
use App\Support\Navigation;

/**
 * Tela administrativa de equipe, convites, vagas e permissões.
 */
final class TeamController
{
    private TeamService $service;

    public function __construct(?TeamService $service = null)
    {
        $this->service = $service ?? new TeamService();
    }

    public function index(Request $request): void
    {
        $this->assertAdmin($request);
        $this->renderIndex($request);
    }

    public function invite(Request $request): void
    {
        $this->assertAdmin($request);

        $email = (string) $request->input('email', '');
        $nomeInput = $request->input('nome', '');
        $nome = is_string($nomeInput) ? $nomeInput : '';

        $result = $this->service->convidar($email, $nome, Auth::contaId(), Auth::id());

        if (($result['ok'] ?? false) === true) {
            if (($result['email_sent'] ?? false) === true) {
                Flash::success((string) $result['message']);
            } else {
                Flash::warning((string) $result['message']);
            }

            Response::redirect('/configuracoes/equipe');
        }

        if ($request->wantsJson()) {
            $this->jsonError($result, $this->statusFor((string) $result['code']));
        }

        $errors = is_array($result['errors'] ?? null) ? $result['errors'] : [];

        if (!isset($errors['geral'])) {
            $errors['geral'] = (string) $result['message'];
        }

        $this->renderIndex($request, $errors, $email, $nome, $this->statusFor((string) $result['code']));
    }

    public function cancelInvite(Request $request, string $id): void
    {
        $this->assertAdmin($request);

        $result = $this->service->cancelar((int) $id, Auth::contaId(), Auth::id());
        $this->finishAction($request, $result);
    }

    public function resendInvite(Request $request, string $id): void
    {
        $this->assertAdmin($request);

        $result = $this->service->reenviar((int) $id, Auth::contaId(), Auth::id());
        $this->finishAction($request, $result);
    }

    public function updatePermissions(Request $request, string $id): void
    {
        $this->assertAdmin($request);

        $result = $this->service->atualizarPermissoes(
            (int) $id,
            Auth::contaId(),
            $this->boolInput($request->input('editar')),
            $this->boolInput($request->input('excluir')),
            $this->boolInput($request->input('fechar')),
            Auth::id()
        );

        if (($result['ok'] ?? false) === true) {
            $member = $result['member'] ?? null;

            if ($request->wantsJson()) {
                Response::json([
                    'ok' => true,
                    'data' => $member instanceof TeamMember ? $member->toArray() : [],
                    'message' => (string) $result['message'],
                    'csrf' => csrf_token(),
                ]);
            }

            Flash::success((string) $result['message']);
            Response::redirect('/configuracoes/equipe');
        }

        if ($request->wantsJson()) {
            $this->jsonError($result, $this->statusFor((string) $result['code']));
        }

        $this->failAction($result);
    }

    public function remove(Request $request, string $id): void
    {
        $this->assertAdmin($request);

        $result = $this->service->remover((int) $id, Auth::contaId(), Auth::id());
        $this->finishAction($request, $result);
    }

    public function reactivate(Request $request, string $id): void
    {
        $this->assertAdmin($request);

        $result = $this->service->reativar((int) $id, Auth::contaId(), Auth::id());
        $this->finishAction($request, $result);
    }

    /**
     * @param array<string, string> $errors
     */
    private function renderIndex(
        Request $request,
        array $errors = [],
        string $oldEmail = '',
        string $oldNome = '',
        int $status = 200
    ): void {
        $contaId = Auth::contaId();
        $uso = $this->service->uso($contaId);
        $membros = $this->service->listar($contaId);

        if ($status !== 200) {
            http_response_code($status);
        }

        View::render('settings.equipe', [
            'pageTitle' => 'Equipe e permissões — Blue Box',
            'usuario' => Auth::requireUser(),
            'navItems' => Navigation::items(),
            'settingsItems' => Navigation::settings(),
            'membros' => $membros,
            'uso' => $uso,
            'errors' => $errors,
            'oldEmail' => $oldEmail,
            'oldNome' => $oldNome,
            'podeConvidar' => $uso->limite > 0 && $uso->disponiveis > 0,
            'limiteAtingido' => $uso->limite < 1 || $uso->disponiveis < 1,
        ], 'app');
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>} $result
     */
    private function finishAction(Request $request, array $result): void
    {
        if (($result['ok'] ?? false) === true) {
            if ($request->wantsJson()) {
                Response::json([
                    'ok' => true,
                    'message' => (string) $result['message'],
                    'email_sent' => $result['email_sent'] ?? null,
                    'csrf' => csrf_token(),
                ]);
            }

            if (($result['email_sent'] ?? null) === false) {
                Flash::warning((string) $result['message']);
            } else {
                Flash::success((string) $result['message']);
            }

            Response::redirect('/configuracoes/equipe');
        }

        if ($request->wantsJson()) {
            $this->jsonError($result, $this->statusFor((string) $result['code']));
        }

        $this->failAction($result);
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>} $result
     */
    private function failAction(array $result): never
    {
        if ((string) ($result['code'] ?? '') === 'not_found') {
            abort(404, (string) $result['message']);
        }

        Flash::error((string) $result['message']);
        Response::redirect('/configuracoes/equipe');
    }

    /**
     * @param array{ok:bool,code:string,message:string,errors:array<string,string>} $result
     */
    private function jsonError(array $result, int $status): never
    {
        Response::json([
            'ok' => false,
            'error' => [
                'code' => strtoupper((string) ($result['code'] ?? 'ERROR')),
                'message' => (string) ($result['message'] ?? 'Não foi possível concluir a ação.'),
                'fields' => $result['errors'] ?? [],
            ],
            'csrf' => csrf_token(),
        ], $status);
    }

    private function statusFor(string $code): int
    {
        return match ($code) {
            'not_found' => 404,
            'limite' => 409,
            'rate_limited' => 429,
            default => 422,
        };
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

        Logger::security('Acesso negado à gestão de equipe.', [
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
