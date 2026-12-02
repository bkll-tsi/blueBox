<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\View;
use App\Repositories\ContaRepository;
use App\Services\PlanCatalog;
use App\Services\TrialLifecycleService;
use App\Support\Auth;

/**
 * Tela de trial encerrado (TASK-08).
 *
 * A rota fica na whitelist do TrialMiddleware. O bloqueio real das demais
 * rotas administrativas continua sendo feito no servidor pelo middleware.
 */
final class TrialController
{
    private ContaRepository $contas;

    private PlanCatalog $planos;

    public function __construct(?ContaRepository $contas = null, ?PlanCatalog $planos = null)
    {
        $this->contas = $contas ?? new ContaRepository();
        $this->planos = $planos ?? new PlanCatalog();
    }

    public function index(): void
    {
        $usuario = Auth::requireUser();
        $conta = $this->contas->find(Auth::contaId());

        if ($conta === null) {
            abort(404, TrialLifecycleService::MSG_CONTA);
        }

        if ($conta->statusConta->isExcluido()) {
            Response::redirect('/login');
        }

        if ($conta->statusConta->isAtivo()) {
            Response::redirect('/painel');
        }

        if (!$conta->statusConta->isBloqueado() && !$conta->trialExpirado()) {
            Response::redirect('/painel');
        }

        $plano = $this->planos->porPorte($conta->porte, $conta->ramoAtividade);

        View::render('app.trial-expirado', [
            'pageTitle' => 'Teste encerrado — Blue Box',
            'usuario' => $usuario,
            'conta' => $conta,
            'plano' => $plano,
            'linkContratacao' => 'mailto:comercial@bluebox.com.br?subject='
                . rawurlencode('Contratação do Blue Box — ' . $conta->nomeEmpresa),
        ], 'auth');
    }
}
