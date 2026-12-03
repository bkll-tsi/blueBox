<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\ReportService;
use App\Support\Auth;
use App\Support\Navigation;

/**
 * Relatórios e indicadores (TASK-21).
 *
 * A página é renderizada no servidor e funciona sem JavaScript. O endpoint
 * `/relatorios/dados` devolve o mesmo payload por papel para atualizações
 * opcionais via fetch.
 */
final class ReportController
{
    private ReportService $service;

    public function __construct(?ReportService $service = null)
    {
        $this->service = $service ?? new ReportService();
    }

    public function index(Request $request): void
    {
        $usuario = Auth::requireUser();
        $resultado = $this->service->montar($usuario, $request->all());

        View::render('app.relatorios', [
            'pageTitle' => ($usuario->isAdmin() ? 'Relatórios' : 'Meus indicadores') . ' — Blue Box',
            'usuario' => $usuario,
            'report' => $resultado['dados'],
            'filtros' => $resultado['filtros'],
            'errors' => $resultado['errors'],
            'opcoes' => $resultado['opcoes'],
            'navItems' => Navigation::items(),
            'settingsItems' => Navigation::settings(),
            'csrf' => csrf_token(),
        ], 'app');
    }

    public function data(Request $request): void
    {
        $usuario = Auth::requireUser();
        $resultado = $this->service->montar($usuario, $request->all());

        header('Cache-Control: private, no-store, max-age=0');
        header('Vary: Accept');

        if ($resultado['errors'] !== []) {
            Response::json([
                'ok' => false,
                'errors' => $resultado['errors'],
            ], 422);
        }

        Response::json([
            'ok' => true,
            'data' => $resultado['dados']->toArray(),
        ]);
    }
}
