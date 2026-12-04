<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\NotificacaoService;
use App\Support\Auth;
use App\Support\Flash;

/**
 * Notificações internas do usuário autenticado.
 *
 * A listagem é carregada pelo layout do app e esta rota serve apenas para
 * marcar como lidas, sempre limitada à conta do usuário da sessão.
 */
final class NotificationController
{
    private NotificacaoService $service;

    public function __construct(?NotificacaoService $service = null)
    {
        $this->service = $service ?? new NotificacaoService();
    }

    public function markAllRead(Request $request): void
    {
        $usuario = Auth::requireUser();
        $ok = $this->service->marcarTodasLidas($usuario->id, $usuario->contaId);

        if ($request->wantsJson()) {
            Response::json([
                'ok' => $ok,
                'message' => 'Notificações marcadas como lidas.',
                'csrf' => csrf_token(),
            ]);
        }

        if ($ok) {
            Flash::success('Notificações marcadas como lidas.');
        }

        Response::redirect($this->destino($request));
    }

    private function destino(Request $request): string
    {
        $redirect = $request->input('redirect');

        if (is_string($redirect) && $redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            return $redirect;
        }

        return '/painel';
    }
}
