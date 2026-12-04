<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\View;
use App\Services\DashboardService;
use App\Services\ProposalService;
use App\Support\Auth;
use App\Support\Navigation;

/**
 * Painel de gestão (TASK-20).
 *
 * Primeira tela após o login. A visibilidade dos valores é resolvida pelo
 * DashboardService antes da renderização; a view nunca recebe chaves
 * financeiras quando o usuário é colaborador.
 */
final class DashboardController
{
    private DashboardService $service;

    private ProposalService $proposals;

    public function __construct(
        ?DashboardService $service = null,
        ?ProposalService $proposals = null
    ) {
        $this->service = $service ?? new DashboardService();
        $this->proposals = $proposals ?? new ProposalService();
    }

    public function index(Request $request): void
    {
        $usuario = Auth::requireUser();

        View::render('app.painel', [
            'pageTitle' => 'Painel — Blue Box',
            'bodyClass' => 'app-body--painel',
            'usuario' => $usuario,
            'dashboard' => $this->service->montar($usuario),
            'aprovacoes' => $this->proposals->atividadesAprovacao($usuario),
            'navItems' => Navigation::items(),
            'settingsItems' => Navigation::settings(),
            'csrf' => csrf_token(),
        ], 'app');
    }
}
