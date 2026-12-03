<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\DTO\AgendaEvento;
use App\Services\AgendaService;
use App\Support\Auth;
use App\Support\Navigation;

/**
 * Agenda (TASK-22 — tela Could / D-13).
 *
 * A tela é somente leitura e derivada das tarefas, previsões de fechamento e
 * execuções. Não existe tabela de eventos nem qualquer valor financeiro no
 * HTML, no JSON ou nos atributos `data-*`. O endpoint `/agenda/dados` exige
 * `Accept: application/json` e responde 406 sem ele (escolha documentada).
 */
final class AgendaController
{
    private AgendaService $service;

    public function __construct(?AgendaService $service = null)
    {
        $this->service = $service ?? new AgendaService();
    }

    public function index(Request $request): void
    {
        $usuario = Auth::requireUser();
        $agenda = $this->service->montar($usuario, $request->all());

        header('Cache-Control: private, no-store, max-age=0');

        View::render('app.agenda', [
            'pageTitle' => 'Agenda — Blue Box',
            'usuario' => $usuario,
            'navItems' => Navigation::items(),
            'settingsItems' => Navigation::settings(),
            'agenda' => $agenda,
            'csrf' => csrf_token(),
        ], 'app');
    }

    public function data(Request $request): void
    {
        $usuario = Auth::requireUser();

        header('Cache-Control: private, no-store, max-age=0');
        header('Vary: Accept');

        if (!$request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => [
                    'code' => 'NOT_ACCEPTABLE',
                    'message' => 'Envie Accept: application/json para consultar a agenda.',
                ],
            ], 406);
        }

        $agenda = $this->service->montar($usuario, $request->all());

        if ($agenda['errors'] !== []) {
            Response::json([
                'ok' => false,
                'errors' => $agenda['errors'],
                'message' => (string) reset($agenda['errors']),
            ], 422);
        }

        Response::json([
            'ok' => true,
            'data' => [
                'mes' => $agenda['mes'],
                'inicio' => $agenda['inicio'],
                'fim' => $agenda['fim'],
                'hoje' => $agenda['hoje'],
                'eventos' => array_map(
                    static fn (AgendaEvento $evento): array => $evento->toArray(),
                    $agenda['eventos']
                ),
                'por_dia' => (object) $agenda['por_dia'],
                'truncado' => $agenda['truncado'],
            ],
        ]);
    }
}
