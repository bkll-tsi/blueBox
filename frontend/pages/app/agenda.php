<?php

declare(strict_types=1);

use App\DTO\AgendaEvento;

/**
 * Agenda (TASK-22 — tela Could / D-13).
 *
 * Visão de calendário derivada de tarefas pendentes, previsões de fechamento
 * e execuções de serviço. Esta tela NÃO cria tabela, NÃO grava nada e NÃO
 * exibe valores financeiros — nem no HTML, nem em `data-*`, nem no JSON.
 * Funciona sem JavaScript por `?mes=YYYY-MM&responsavel={id}&dia=YYYY-MM-DD`.
 *
 * @var \App\Models\Usuario $usuario
 * @var array{
 *   mes:string,inicio:string,fim:string,hoje:string,label:string,
 *   anterior:?string,proximo:?string,atual:bool,
 *   eventos:array<int,AgendaEvento>,por_dia:array<string,int>,
 *   truncado:bool,total:int,semanas:array<int,array{label:string,dias:array<int,array<string,mixed>>}>,
 *   dia:string,dia_label:string,
 *   filtros:array{responsavel:?int},
 *   opcoes:array{responsaveis:array<int,array{value:string,label:string}>},
 *   errors:array<string,string>
 * } $agenda
 */
$admin = $usuario->isAdmin();
$mes = $agenda['mes'];
$hoje = $agenda['hoje'];
$mesAtual = substr($hoje, 0, 7);
$responsavelSelecionado = $agenda['filtros']['responsavel'];
$responsavelQuery = $admin && $responsavelSelecionado !== null
    ? ['responsavel' => (string) $responsavelSelecionado]
    : [];
$urlMes = static function (string $destino) use ($responsavelQuery): string {
    return url('/agenda?' . http_build_query(['mes' => $destino] + $responsavelQuery));
};
$urlDia = static function (string $data) use ($responsavelQuery): string {
    return url('/agenda?' . http_build_query([
        'mes' => substr($data, 0, 7),
        'dia' => $data,
    ] + $responsavelQuery));
};
$eventosPorDia = [];

foreach ($agenda['eventos'] as $evento) {
    $eventosPorDia[$evento->data][] = $evento;
}

$eventosDoDia = $eventosPorDia[$agenda['dia']] ?? [];
$labelTipo = [
    AgendaEvento::TIPO_TAREFA => 'Tarefa',
    AgendaEvento::TIPO_PREVISAO => 'Previsão de fechamento',
    AgendaEvento::TIPO_EXECUCAO => 'Execução',
];
$diasSemana = ['seg', 'ter', 'qua', 'qui', 'sex', 'sáb', 'dom'];
$hojeNoMes = $agenda['dia'] === $hoje;
?>
<link rel="stylesheet" href="<?= e(asset('css/agenda.css')) ?>">

<div
    class="agenda-page"
    data-agenda
    data-mes="<?= e($mes) ?>"
    data-hoje="<?= e($hoje) ?>"
    data-dia="<?= e($agenda['dia']) ?>"
    data-admin="<?= $admin ? '1' : '0' ?>"
    data-responsavel="<?= e($responsavelSelecionado !== null ? (string) $responsavelSelecionado : '') ?>"
    data-base="<?= e(url('/agenda')) ?>"
    data-api="<?= e(url('/agenda/dados')) ?>"
>
    <div class="page-head agenda-head">
        <div>
            <p class="page-eyebrow">Visão de calendário</p>
            <h1 class="page-title">Agenda</h1>
            <p class="page-subtitle" data-agenda-subtitle><?= e($agenda['label']) ?></p>
        </div>

        <nav class="agenda-toolbar" aria-label="Navegação do calendário">
            <a
                class="btn btn--ghost"
                href="<?= e($agenda['anterior'] !== null ? $urlMes($agenda['anterior']) : '#') ?>"
                aria-label="Mês anterior"
                data-agenda-nav="anterior"
                data-mes="<?= e($agenda['anterior'] ?? '') ?>"
                <?= $agenda['anterior'] === null ? 'hidden aria-disabled="true"' : 'aria-disabled="false"' ?>
            >‹ Mês anterior</a>

            <a
                class="btn btn--ghost"
                href="<?= e($urlMes($mesAtual)) ?>"
                data-agenda-nav="hoje"
                data-mes="<?= e($mesAtual) ?>"
                <?= $mes === $mesAtual ? 'aria-current="date"' : '' ?>
            >Hoje</a>

            <a
                class="btn btn--ghost"
                href="<?= e($agenda['proximo'] !== null ? $urlMes($agenda['proximo']) : '#') ?>"
                aria-label="Próximo mês"
                data-agenda-nav="proximo"
                data-mes="<?= e($agenda['proximo'] ?? '') ?>"
                <?= $agenda['proximo'] === null ? 'hidden aria-disabled="true"' : 'aria-disabled="false"' ?>
            >Próximo mês ›</a>
        </nav>
    </div>

    <?php foreach (array_values(array_unique($agenda['errors'])) as $mensagem): ?>
        <div class="alert alert--warning page-alert" role="alert"><?= e($mensagem) ?></div>
    <?php endforeach; ?>

    <?php if ($admin): ?>
        <form class="panel-card agenda-filters" method="get" action="<?= e(url('/agenda')) ?>" data-agenda-filter>
            <input type="hidden" name="mes" value="<?= e($mes) ?>">
            <?php
            $id = 'agenda-responsavel';
            $name = 'responsavel';
            $label = 'Responsável';
            $value = $responsavelSelecionado !== null ? (string) $responsavelSelecionado : '';
            $options = $agenda['opcoes']['responsaveis'];
            $blank = 'Todos';
            $hint = null;
            $error = null;
            require BASE_PATH . '/frontend/components/ui/select.php';
            ?>
            <button class="btn btn--primary" type="submit">Aplicar</button>
            <p class="agenda-filters__hint">O filtro vale para o mês exibido.</p>
        </form>
    <?php endif; ?>

    <ul class="agenda-legend" aria-label="Legenda dos tipos de compromisso">
        <li class="agenda-legend__item">
            <span class="agenda-dot agenda-dot--tarefa" aria-hidden="true"></span>
            <span>Tarefa</span>
        </li>
        <li class="agenda-legend__item">
            <span class="agenda-dot agenda-dot--previsao" aria-hidden="true"></span>
            <span>Previsão de fechamento</span>
        </li>
        <li class="agenda-legend__item">
            <span class="agenda-dot agenda-dot--execucao" aria-hidden="true"></span>
            <span>Execução</span>
        </li>
        <li class="agenda-legend__item">
            <span class="agenda-dot agenda-dot--atrasado" aria-hidden="true"></span>
            <span>Atrasado</span>
        </li>
    </ul>

    <div class="alert alert--warning page-alert" data-agenda-truncado role="alert" <?= $agenda['truncado'] ? '' : 'hidden' ?>>
        Muitos eventos no mês. Filtre por responsável.
    </div>

    <div class="alert alert--error page-alert" data-agenda-error role="alert" hidden>
        <span data-agenda-error-message>Não foi possível carregar a agenda.</span>
        <button class="btn btn--ghost agenda-retry" type="button" data-agenda-retry>Tentar novamente</button>
    </div>

    <p class="agenda-loading" data-agenda-loading role="status" hidden>
        <span class="sr-only">Carregando agenda…</span>
        <span class="agenda-loading__bars" aria-hidden="true">
            <span class="agenda-loading__bar"></span>
            <span class="agenda-loading__bar"></span>
            <span class="agenda-loading__bar"></span>
        </span>
    </p>

    <p class="sr-only" data-agenda-feedback aria-live="polite"></p>

    <div class="agenda-empty" data-agenda-empty <?= $agenda['eventos'] === [] ? '' : 'hidden' ?>>
        <?php
        $title = 'Nenhum compromisso neste mês.';
        $description = 'Tarefas pendentes, previsões de fechamento e execuções ativas aparecerão aqui.';
        $icon = 'calendar';
        $ctaLabel = null;
        $ctaUrl = null;
        $ctaHint = null;
        require BASE_PATH . '/frontend/components/ui/empty-state.php';
        ?>
    </div>

    <div class="agenda-layout">
        <section class="panel-card agenda-calendar" aria-labelledby="agenda-calendario-titulo">
            <div class="section-head agenda-calendar__head">
                <h2 class="section-title" id="agenda-calendario-titulo">Calendário</h2>
                <span class="section-hint">Segunda a domingo</span>
            </div>

            <div class="agenda-weekdays" role="row">
                <?php foreach ($diasSemana as $diaSemana): ?>
                    <span role="columnheader"><?= e($diaSemana) ?></span>
                <?php endforeach; ?>
            </div>

            <div
                class="agenda-grid"
                role="grid"
                aria-label="Calendário de <?= e($agenda['label']) ?>"
                data-agenda-grid
            >
                <?php foreach ($agenda['semanas'] as $semana): ?>
                    <div class="agenda-week" role="row">
                        <span class="agenda-week__label" role="presentation" aria-hidden="true"><?= e($semana['label']) ?></span>

                        <?php foreach ($semana['dias'] as $celula): ?>
                            <?php
                            $data = (string) $celula['data'];
                            $foraMes = (bool) $celula['fora_mes'];
                            $selecionado = $data === $agenda['dia'];
                            $celulaEventos = $foraMes ? [] : ($eventosPorDia[$data] ?? []);
                            $classeCelula = 'agenda-day'
                                . ($foraMes ? ' agenda-day--fora' : '')
                                . ((bool) $celula['hoje'] ? ' agenda-day--hoje' : '');
                            ?>
                            <div
                                class="<?= e($classeCelula) ?>"
                                role="gridcell"
                                aria-selected="<?= $selecionado ? 'true' : 'false' ?>"
                                data-date="<?= e($data) ?>"
                            >
                                <?php if ($foraMes): ?>
                                    <div class="agenda-day__link agenda-day__link--fora">
                                        <span class="agenda-day__number"><?= e((string) $celula['dia']) ?></span>
                                    </div>
                                <?php else: ?>
                                    <a
                                        class="agenda-day__link"
                                        href="<?= e($urlDia($data)) ?>"
                                        data-agenda-day
                                        data-date="<?= e($data) ?>"
                                        aria-label="<?= e((string) $celula['aria_label']) ?>"
                                        <?= (bool) $celula['hoje'] ? 'aria-current="date"' : '' ?>
                                    >
                                        <span class="agenda-day__number"><?= e((string) $celula['dia']) ?></span>

                                        <?php if ($celulaEventos !== []): ?>
                                            <ul class="agenda-day__events">
                                                <?php foreach (array_slice($celulaEventos, 0, 3) as $evento): ?>
                                                    <li class="agenda-day__event<?= $evento->atrasado ? ' is-late' : '' ?>">
                                                        <span class="agenda-dot agenda-dot--<?= e($evento->tipo) ?>" aria-hidden="true"></span>
                                                        <span class="sr-only"><?= e($labelTipo[$evento->tipo] ?? 'Compromisso') ?>: </span>
                                                        <?php if ($evento->atrasado): ?>
                                                            <span class="sr-only">Atrasado. </span>
                                                        <?php endif; ?>
                                                        <?php if ($evento->hora !== null): ?>
                                                            <span class="agenda-day__hour"><?= e($evento->hora) ?></span>
                                                        <?php endif; ?>
                                                        <span class="agenda-day__event-title"><?= e($evento->titulo) ?></span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>

                                            <?php if (count($celulaEventos) > 3): ?>
                                                <span class="agenda-day__more">+<?= e((string) (count($celulaEventos) - 3)) ?></span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <aside class="panel-card agenda-panel" aria-labelledby="agenda-panel-titulo" data-agenda-panel>
            <div class="section-head agenda-panel__head">
                <h2 class="section-title" id="agenda-panel-titulo">Detalhes do dia</h2>
                <button class="agenda-panel__close" type="button" aria-label="Fechar detalhe do dia" data-agenda-panel-close hidden><img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="16" height="16"></button>
            </div>

            <p class="agenda-panel__date" data-agenda-panel-date><?= e($agenda['dia_label']) ?></p>
            <p class="agenda-panel__count" data-agenda-panel-count>
                <?= e((string) count($eventosDoDia)) ?>
                <?= count($eventosDoDia) === 1 ? 'compromisso' : 'compromissos' ?>
            </p>

            <div class="agenda-panel__events" data-agenda-panel-events aria-live="polite">
                <?php if ($eventosDoDia === []): ?>
                    <p class="agenda-panel__empty">Nenhum compromisso neste dia.</p>
                <?php else: ?>
                    <?php foreach ($eventosDoDia as $evento): ?>
                        <article class="agenda-detail">
                            <div class="agenda-detail__head">
                                <span class="agenda-detail__type agenda-detail__type--<?= e($evento->tipo) ?>">
                                    <span class="agenda-dot agenda-dot--<?= e($evento->tipo) ?>" aria-hidden="true"></span>
                                    <?= e($labelTipo[$evento->tipo] ?? 'Compromisso') ?>
                                </span>
                                <span class="agenda-detail__time"><?= e($evento->hora ?? 'Dia inteiro') ?></span>
                                <?php if ($evento->atrasado): ?>
                                    <span class="badge agenda-badge--late">Atrasado</span>
                                <?php endif; ?>
                            </div>

                            <h3 class="agenda-detail__title"><?= e($evento->titulo) ?></h3>

                            <dl class="agenda-detail__facts">
                                <div>
                                    <dt>Cliente</dt>
                                    <dd><?= e($evento->cliente !== '' ? $evento->cliente : '—') ?></dd>
                                </div>
                                <div>
                                    <dt>Responsável</dt>
                                    <dd><?= e($evento->responsavel !== '' ? $evento->responsavel : '—') ?></dd>
                                </div>
                                <div>
                                    <dt>Status</dt>
                                    <dd><?= e($evento->statusLabel()) ?></dd>
                                </div>
                            </dl>

                            <a class="agenda-detail__link" href="<?= e(url($evento->url)) ?>">
                                <?= $evento->tipo === AgendaEvento::TIPO_EXECUCAO ? 'Abrir execução' : 'Abrir negócio' ?> →
                            </a>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($hojeNoMes): ?>
                <p class="agenda-panel__hint">Dica: use as setas para navegar entre os dias, Enter para abrir e Esc para fechar.</p>
            <?php endif; ?>
        </aside>
    </div>
</div>

<script type="module" src="<?= e(asset('js/modules/agenda.js')) ?>"></script>
