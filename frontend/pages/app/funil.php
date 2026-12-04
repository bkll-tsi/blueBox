<?php

declare(strict_types=1);

/**
 * Funil de vendas — quadro Kanban (TASK-11).
 *
 * Mantém o layout original do funil (page-head, funnel-kpis, funnel-toolbar,
 * funnel-board, funnel-column, deal-card) e substitui os dados de prévia pelos
 * negócios reais. Sem JavaScript, filtros e formulários continuam funcionando.
 *
 * @var \App\Models\Usuario $usuario
 * @var bool $admin
 * @var bool $podeCriar
 * @var bool $podeEditar
 * @var bool $podeExcluir
 * @var array<int, array{value:string,label:string,probabilidade:int}> $etapas
 * @var array<int, array{value:string,label:string}> $origens
 * @var array<string, array<int, array<string, mixed>>> $cardsPorEtapa
 * @var array<string, int> $totaisEtapa
 * @var array<string, int> $ocultosEtapa
 * @var int $totalCards
 * @var array{abertos:int,valor_aberto_centavos:?int,atrasados:int,quentes:int,ticket_medio_centavos:?int} $indicadores
 * @var array{responsavel:?int,cliente:?int,origem:?string,de:?string,ate:?string,prioridades:bool} $filtros
 * @var array<int, array{id:int,nome:string,cidade:?string,uf:?string}> $clientesOpcoes
 * @var array<int, array{id:int,nome:string,sobrenome:string}> $responsaveisOpcoes
 * @var array<int, array{id:int,nome:string}> $servicosOpcoes
 * @var array<string, string> $errors
 * @var array<string, string> $old
 * @var array<string, mixed>|null $editando
 * @var int|null $editarId
 * @var bool $abrirNovo
 * @var string $etapaPadrao
 * @var string $csrf
 */

$erro = static fn (string $campo): string => error_for($errors, $campo);
$invalido = static fn (string $campo): bool => has_error($errors, $campo);
$erroGeral = (string) ($errors['geral'] ?? '');
$modalAberto = $abrirNovo || $editando !== null;
$tituloModal = $editando !== null ? 'Editar negócio' : 'Novo negócio';

$valorCampo = static function (string $campo, string $padrao = '') use ($old, $editando): string {
    if ($old !== []) {
        return (string) ($old[$campo] ?? '');
    }

    if ($editando === null) {
        return $padrao;
    }

    $mapa = ['valor' => 'valor_input'];

    return (string) ($editando[$mapa[$campo] ?? $campo] ?? $padrao);
};

$opcaoSelecionada = static fn (mixed $atual, mixed $opcao): string => (string) $atual === (string) $opcao ? ' selected' : '';
$hoje = date('Y-m-d');
$prazoMaximo = date('Y-m-d', strtotime('+5 years'));
$acaoModal = $editando !== null
    ? url('/funil/negocios/' . (string) $editarId)
    : url('/funil/negocios');

$temFiltros = $filtros['responsavel'] !== null
    || $filtros['cliente'] !== null
    || $filtros['origem'] !== null
    || $filtros['de'] !== null
    || $filtros['ate'] !== null
    || $filtros['prioridades'];

$valorLabel = static function (?int $valorCentavos): string {
    return $valorCentavos === null
        ? 'Sem valor'
        : 'R$' . number_format($valorCentavos / 100, 0, ',', '.');
};

$valorCompacto = static function (?int $valorCentavos): string {
    return 'R$' . number_format(($valorCentavos ?? 0) / 100, 0, ',', '.');
};

$valorPonderado = $indicadores['valor_ponderado_centavos'] ?? null;
$conversao = $indicadores['conversao'] ?? null;
$conversaoLabel = $conversao === null
    ? '—'
    : number_format((float) $conversao, 0, ',', '.') . '%';
?>
<link rel="stylesheet" href="<?= e(asset('css/clients.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/funnel.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/deal-detail.css')) ?>">

<div
    class="funnel-page"
    data-funnel
    data-admin="<?= $admin ? '1' : '0' ?>"
    data-csrf="<?= e($csrf) ?>"
    data-deal-base="<?= e(url('/funil/negocios')) ?>"
>
    <div class="page-head funnel-head">
        <h1 class="page-title">Funil de vendas</h1>
        <p class="page-subtitle">Arraste os negócios entre as etapas para atualizar o andamento.</p>
    </div>

    <?php if ($erroGeral !== ''): ?>
        <div class="alert alert--error funnel-page-alert" role="alert"><?= e($erroGeral) ?></div>
    <?php endif; ?>

    <section class="funnel-kpis funnel-kpis--<?= $admin ? '4' : '3' ?>" aria-label="Indicadores do funil" data-kpis>
        <article class="funnel-kpi">
            <span class="funnel-kpi__icon" aria-hidden="true">
                <img class="funnel-icon funnel-icon--light" src="<?= e(asset('icons/layers.png')) ?>" alt="" width="20" height="20">
            </span>
            <p class="funnel-kpi__label">Em aberto</p>
            <p class="funnel-kpi__value" data-kpi="abertos"><?= e((string) $indicadores['abertos']) ?></p>
        </article>

        <?php if ($admin): ?>
            <article class="funnel-kpi">
                <span class="funnel-kpi__icon" aria-hidden="true">
                    <img class="funnel-icon funnel-icon--light" src="<?= e(asset('icons/dollar.png')) ?>" alt="" width="12" height="21">
                </span>
                <p class="funnel-kpi__label">Valor no funil</p>
                <p class="funnel-kpi__value" data-kpi="valor"><?= e($valorCompacto($indicadores['valor_aberto_centavos'] ?? 0)) ?></p>
            </article>

            <article class="funnel-kpi">
                <span class="funnel-kpi__icon" aria-hidden="true">
                    <img class="funnel-icon funnel-icon--light" src="<?= e(asset('icons/target.png')) ?>" alt="" width="19" height="19">
                </span>
                <p class="funnel-kpi__label">Previsão ponderada</p>
                <p class="funnel-kpi__value" data-kpi="previsao"><?= e($valorCompacto($valorPonderado ?? 0)) ?></p>
            </article>

            <article class="funnel-kpi">
                <span class="funnel-kpi__icon" aria-hidden="true">
                    <img class="funnel-icon funnel-icon--light" src="<?= e(asset('icons/trend.png')) ?>" alt="" width="19" height="12">
                </span>
                <p class="funnel-kpi__label">Taxa de conversão</p>
                <p class="funnel-kpi__value" data-kpi="conversao"><?= e($conversaoLabel) ?></p>
            </article>
        <?php else: ?>
            <article class="funnel-kpi">
                <span class="funnel-kpi__icon" aria-hidden="true">
                    <img class="funnel-icon funnel-icon--light" src="<?= e(asset('icons/clock.png')) ?>" alt="" width="19" height="19">
                </span>
                <p class="funnel-kpi__label">Atrasados</p>
                <p class="funnel-kpi__value" data-kpi="atrasados"><?= e((string) $indicadores['atrasados']) ?></p>
            </article>

            <article class="funnel-kpi">
                <span class="funnel-kpi__icon" aria-hidden="true">
                    <img class="funnel-icon funnel-icon--light" src="<?= e(asset('icons/zap.png')) ?>" alt="" width="17" height="21">
                </span>
                <p class="funnel-kpi__label">Quentes (7 dias)</p>
                <p class="funnel-kpi__value" data-kpi="quentes"><?= e((string) $indicadores['quentes']) ?></p>
            </article>
        <?php endif; ?>
    </section>

    <div class="funnel-toolbar">
        <button
            class="funnel-toolbar__title"
            type="button"
            data-funnel-collapse
            aria-expanded="true"
            aria-controls="funnel-board"
        >
            <span class="funnel-toolbar__icon" aria-hidden="true">
                <img class="funnel-icon" src="<?= e(asset('icons/funnel.png')) ?>" alt="" width="19" height="18">
            </span>
            <span>Funil de vendas</span>
            <img class="funnel-toolbar__chevron" src="<?= e(asset('icons/chevronDown.png')) ?>" alt="" width="14" height="8" aria-hidden="true">
        </button>

        <div class="funnel-actions">
            <details class="funnel-filter"<?= $temFiltros ? ' open' : '' ?>>
                <summary class="funnel-filter__button">Filtros</summary>

                <form
                    class="funnel-filter__menu funnel-filter__form"
                    method="get"
                    action="<?= e(url('/funil')) ?>"
                    data-funnel-filters
                    aria-label="Filtros do funil"
                >
                    <div class="field">
                        <label for="funnel-filtro-responsavel">Responsável</label>
                        <select id="funnel-filtro-responsavel" name="responsavel_id">
                            <option value="">Todos</option>
                            <?php foreach ($responsaveisOpcoes as $responsavel): ?>
                                <option value="<?= e((string) $responsavel['id']) ?>"<?= $opcaoSelecionada($filtros['responsavel'], $responsavel['id']) ?>>
                                    <?= e(trim($responsavel['nome'] . ' ' . $responsavel['sobrenome'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="funnel-filtro-cliente">Cliente</label>
                        <select id="funnel-filtro-cliente" name="cliente_id">
                            <option value="">Todos</option>
                            <?php foreach ($clientesOpcoes as $cliente): ?>
                                <option value="<?= e((string) $cliente['id']) ?>"<?= $opcaoSelecionada($filtros['cliente'], $cliente['id']) ?>>
                                    <?= e($cliente['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="funnel-filtro-origem">Origem</label>
                        <select id="funnel-filtro-origem" name="origem">
                            <option value="">Todas</option>
                            <?php foreach ($origens as $origem): ?>
                                <option value="<?= e($origem['value']) ?>"<?= $opcaoSelecionada($filtros['origem'], $origem['value']) ?>>
                                    <?= e($origem['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="funnel-filter__dates">
                        <div class="field">
                            <label for="funnel-filtro-de">Previsão de</label>
                            <input id="funnel-filtro-de" type="date" name="de" value="<?= e((string) ($filtros['de'] ?? '')) ?>">
                        </div>

                        <div class="field">
                            <label for="funnel-filtro-ate">Previsão até</label>
                            <input id="funnel-filtro-ate" type="date" name="ate" value="<?= e((string) ($filtros['ate'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="funnel-filter__footer">
                        <label class="check funnel-filter__check">
                            <input type="checkbox" name="prioridades" value="1"<?= $filtros['prioridades'] ? ' checked' : '' ?>>
                            <span>Só prioridades</span>
                        </label>

                        <div class="funnel-filter__actions">
                            <button class="btn btn--primary" type="submit">Aplicar</button>
                            <a class="btn btn--ghost" href="<?= e(url('/funil')) ?>">Limpar</a>
                        </div>
                    </div>
                </form>
            </details>

            <?php if ($podeCriar): ?>
                <a class="funnel-add" href="<?= e(url('/funil?novo=1')) ?>" data-new-deal>Novo negócio</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($totalCards === 0): ?>
        <div class="funnel-empty-global">
            <div class="empty-state">
                <span class="empty-state__icon">
                    <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        <path d="M3 4h18l-7 8v7l-4 2v-9L3 4z"/>
                    </svg>
                </span>
                <h3 class="empty-state__title">
                    <?= e($temFiltros ? 'Nenhum negócio com esses filtros' : 'Nenhum negócio no funil') ?>
                </h3>
                <p class="empty-state__text">
                    <?= e($temFiltros
                        ? 'Ajuste ou limpe os filtros para ver outras oportunidades.'
                        : 'Crie o primeiro negócio para acompanhar as oportunidades por etapa.') ?>
                </p>
                <?php if ($podeCriar): ?>
                    <a class="btn btn--ghost empty-state__cta" href="<?= e(url('/funil?novo=1')) ?>" data-new-deal>
                        Criar negócio
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="funnel-board-wrap" data-board-wrap>
        <div class="funnel-board" id="funnel-board" data-board aria-label="Negócios por etapa do funil">
        <?php foreach ($etapas as $etapa): ?>
            <?php
            $etapaValor = $etapa['value'];
            $cards = $cardsPorEtapa[$etapaValor] ?? [];
            $totalEtapa = (int) ($totaisEtapa[$etapaValor] ?? count($cards));
            $ocultos = (int) ($ocultosEtapa[$etapaValor] ?? 0);
            $totalValorEtapa = $admin
                ? array_sum(array_map(static fn (array $card): int => (int) ($card['valor_centavos'] ?? 0), $cards))
                : null;
            $totalPonderadoEtapa = $admin
                ? (int) array_sum(array_map(
                    static fn (array $card): int => (int) round(
                        ((int) ($card['valor_centavos'] ?? 0) * (int) ($etapa['probabilidade'] ?? 0)) / 100
                    ),
                    $cards
                ))
                : null;
            $idTitulo = 'funnel-etapa-' . $etapaValor;
            ?>
            <section
                class="funnel-column"
                data-column
                data-etapa="<?= e($etapaValor) ?>"
                data-etapa-label="<?= e($etapa['label']) ?>"
                aria-labelledby="<?= e($idTitulo) ?>"
            >
                <div class="funnel-column__head">
                    <div class="funnel-column__heading funnel-column__heading--static">
                        <div class="funnel-column__ident">
                            <h2 class="funnel-column__name" id="<?= e($idTitulo) ?>"><?= e($etapa['label']) ?></h2>
                            <?php if ($admin): ?>
                                <p class="funnel-column__totals" data-column-totals>
                                    <?= e($valorCompacto($totalValorEtapa ?? 0)) ?>
                                    <span>· pond. <?= e($valorCompacto($totalPonderadoEtapa ?? 0)) ?></span>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <span class="funnel-column__count" data-column-count><?= e((string) $totalEtapa) ?></span>
                </div>

                <div class="funnel-cards" data-cards>
                    <p class="funnel-column__empty" data-empty<?= $cards !== [] ? ' hidden' : '' ?>>Nenhum negócio nesta etapa</p>

                    <?php foreach ($cards as $card): ?>
                        <?php
                        $cardId = (int) $card['id'];
                        $cardJson = json_encode(
                            $card,
                            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                        ) ?: '{}';
                        $selectId = 'funnel-move-' . $cardId;
                        $previsaoCard = (string) ($card['previsao_fechamento'] ?? '');
                        $diasAtraso = null;

                        if (($card['atrasado'] ?? false) === true && $previsaoCard !== '') {
                            $diasAtraso = max(0, (int) (new DateTimeImmutable('today'))->diff(new DateTimeImmutable($previsaoCard))->days);
                        }

                        $accent = ($card['atrasado'] ?? false) === true
                            ? 'risk'
                            : ((($card['quente'] ?? false) === true) ? 'attn' : 'ok');
                        $valorPonderadoCard = $admin
                            ? (int) round(
                                ((int) ($card['valor_centavos'] ?? 0) * (int) ($etapa['probabilidade'] ?? 0)) / 100
                            )
                            : null;
                        $proximaTarefa = $card['proxima_tarefa'] ?? null;
                        $rotuloProxima = $proximaTarefa === null
                            ? 'Sem tarefa'
                            : (((string) $proximaTarefa === date('Y-m-d'))
                                ? 'Hoje'
                                : (((string) $proximaTarefa === date('Y-m-d', strtotime('+1 day')))
                                    ? 'Amanhã'
                                    : date_br((string) $proximaTarefa)));
                        ?>
                        <article
                            class="deal-card deal-card--<?= e($accent) ?>"
                            data-card
                            data-id="<?= e((string) $cardId) ?>"
                            data-etapa="<?= e((string) $card['etapa']) ?>"
                            data-previsao="<?= e($previsaoCard) ?>"
                            data-deal-open-url="<?= e(url('/funil/negocios/' . $cardId . '?modal=1')) ?>"
                            <?= $admin ? 'data-valor="' . e((string) ($card['valor_centavos'] ?? '')) . '"' : '' ?>
                            data-deal="<?= e($cardJson) ?>"
                            draggable="true"
                            aria-labelledby="funnel-card-title-<?= e((string) $cardId) ?>"
                        >
                            <div class="deal-card__accent" aria-hidden="true"></div>
                            <div class="deal-card__body">
                                <div class="deal-card__top">
                                    <p class="deal-card__name" id="funnel-card-title-<?= e((string) $cardId) ?>">
                                        <?= e((string) $card['titulo']) ?>
                                    </p>

                                    <span
                                        class="deal-card__health deal-card__health--<?= e($accent) ?>"
                                        title="<?= e($accent === 'risk' ? 'Risco alto' : ($accent === 'attn' ? 'Atenção' : 'Saudável')) ?>"
                                        aria-label="<?= e($accent === 'risk' ? 'Risco alto' : ($accent === 'attn' ? 'Atenção' : 'Saudável')) ?>"
                                    ></span>
                                </div>

                                <p class="deal-card__company"><?= e((string) ($card['cliente_nome'] ?? 'Cliente')) ?></p>

                                <?php if ($admin): ?>
                                    <p class="deal-card__value">
                                        <strong><?= e($valorLabel($card['valor_centavos'] ?? null)) ?></strong>
                                        <em>pond. <?= e($valorCompacto($valorPonderadoCard ?? 0)) ?></em>
                                    </p>
                                <?php endif; ?>

                                <div class="deal-card__next">
                                    <p class="deal-card__next-title">Próxima tarefa</p>
                                    <p class="deal-card__next-date"><?= e($rotuloProxima) ?></p>
                                    <?php if (($card['atrasado'] ?? false) === true): ?>
                                        <span class="deal-card__late">
                                            Atrasada<?= $diasAtraso !== null && $diasAtraso > 0 ? ' há ' . e((string) $diasAtraso) . ' dia' . ($diasAtraso === 1 ? '' : 's') : '' ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="deal-card__foot">
                                    <div class="deal-card__meta">
                                        <span data-card-days><?= e((string) max(0, (int) ($card['dias_etapa'] ?? 0))) ?>d na etapa</span>
                                        <span class="deal-card__origin"><?= e((string) ($card['origem_label'] ?? '')) ?></span>
                                    </div>

                                    <div class="deal-card__meta2">
                                        <?php if (($card['quente'] ?? false) === true && ($card['atrasado'] ?? false) !== true): ?>
                                            <span class="deal-card__hot">Quente</span>
                                        <?php endif; ?>

                                        <details class="deal-card__menu" data-card-menu>
                                            <summary
                                                class="deal-card__menu-button"
                                                aria-label="Ações do negócio <?= e((string) $card['titulo']) ?>"
                                                title="Ações do negócio"
                                            >
                                                <img class="deal-card__lock" src="<?= e(asset('icons/lock.png')) ?>" alt="" width="14" height="14">
                                            </summary>

                                            <div class="deal-card__menu-panel">
                                                <a
                                                    class="deal-card__menu-item"
                                                    href="<?= e(url('/funil/negocios/' . $cardId . '?modal=1')) ?>"
                                                    data-deal-detail-open
                                                >Abrir</a>

                                                <?php if ($podeEditar): ?>
                                                    <a
                                                        class="deal-card__menu-item"
                                                        href="<?= e(url('/funil?editar=' . $cardId)) ?>"
                                                        data-edit-deal
                                                    >Editar</a>
                                                <?php endif; ?>

                                                <form
                                                    class="deal-card__move"
                                                    method="post"
                                                    action="<?= e(url('/funil/negocios/' . $cardId . '/etapa')) ?>"
                                                    data-move-form
                                                >
                                                    <?= csrf_field() ?>
                                                    <label class="deal-card__move-label" for="<?= e($selectId) ?>">Mover para…</label>
                                                    <select id="<?= e($selectId) ?>" name="etapa" required>
                                                        <option value="">Selecione</option>
                                                        <?php foreach ($etapas as $destino): ?>
                                                            <?php if ($destino['value'] === $card['etapa']) { continue; } ?>
                                                            <option value="<?= e($destino['value']) ?>"><?= e($destino['label']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button class="deal-card__move-submit" type="submit">Mover</button>
                                                </form>

                                                <?php if ($podeExcluir): ?>
                                                    <form
                                                        class="deal-card__delete"
                                                        method="post"
                                                        action="<?= e(url('/funil/negocios/' . $cardId . '/excluir')) ?>"
                                                        data-delete-inline
                                                        data-deal-title="<?= e((string) $card['titulo']) ?>"
                                                    >
                                                        <?= csrf_field() ?>
                                                        <button class="deal-card__menu-item deal-card__menu-item--danger" type="submit">Excluir</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </details>
                                    </div>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>

                    <?php if ($ocultos > 0): ?>
                        <p class="funnel-column__truncated">
                            +<?= e((string) $ocultos) ?> negócio<?= $ocultos === 1 ? '' : 's' ?> nesta etapa (limite de 100 cards).
                        </p>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
        </div>
    </div>

    <p class="sr-only" data-live aria-live="polite"></p>
    <div class="funnel-toasts" data-toasts aria-live="polite" aria-atomic="false"></div>

    <?php if ($podeCriar || $editando !== null): ?>
        <dialog
            class="clients-dialog"
            id="funnel-negocio-dialog"
            data-deal-dialog
            data-open="<?= $modalAberto ? '1' : '0' ?>"
            aria-labelledby="funnel-dialog-titulo"
            <?= $modalAberto ? 'open' : '' ?>
        >
            <form class="clients-dialog__form" method="post" action="<?= e($acaoModal) ?>" data-deal-form>
                <?= csrf_field() ?>

                <div class="clients-dialog__head">
                    <h2 class="clients-dialog__title" id="funnel-dialog-titulo" data-deal-dialog-title><?= e($tituloModal) ?></h2>
                    <button class="clients-dialog__close" type="button" data-close-deal aria-label="Fechar"><img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="16" height="16"></button>
                </div>

                <?php if ($erroGeral !== ''): ?>
                    <div class="alert alert--error" role="alert"><?= e($erroGeral) ?></div>
                <?php endif; ?>

                <div class="funnel-form-grid">
                    <div class="field funnel-field--wide<?= $invalido('titulo') ? ' field--error' : '' ?>">
                        <label for="funnel-titulo">Nome do negócio *</label>
                        <input
                            id="funnel-titulo"
                            name="titulo"
                            type="text"
                            value="<?= e($valorCampo('titulo')) ?>"
                            maxlength="160"
                            autocomplete="off"
                            required
                            <?= $invalido('titulo') ? 'aria-invalid="true" aria-describedby="funnel-titulo-error"' : '' ?>
                        >
                        <?php if ($invalido('titulo')): ?>
                            <p class="field__error" id="funnel-titulo-error"><?= e($erro('titulo')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= $invalido('cliente_id') ? ' field--error' : '' ?>">
                        <label for="funnel-cliente">Cliente *</label>
                        <select
                            id="funnel-cliente"
                            name="cliente_id"
                            required
                            <?= $invalido('cliente_id') ? 'aria-invalid="true" aria-describedby="funnel-cliente-error"' : '' ?>
                        >
                            <option value="">Selecione</option>
                            <?php foreach ($clientesOpcoes as $cliente): ?>
                                <option value="<?= e((string) $cliente['id']) ?>"<?= $opcaoSelecionada($valorCampo('cliente_id'), $cliente['id']) ?>>
                                    <?= e($cliente['nome']) ?><?= $cliente['cidade'] !== null ? ' — ' . e($cliente['cidade']) : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($clientesOpcoes === []): ?>
                            <p class="field__help">Cadastre um cliente antes de criar um negócio.</p>
                        <?php endif; ?>
                        <?php if ($invalido('cliente_id')): ?>
                            <p class="field__error" id="funnel-cliente-error"><?= e($erro('cliente_id')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= $invalido('responsavel_id') ? ' field--error' : '' ?>">
                        <label for="funnel-responsavel">Responsável *</label>
                        <select
                            id="funnel-responsavel"
                            name="responsavel_id"
                            required
                            <?= $invalido('responsavel_id') ? 'aria-invalid="true" aria-describedby="funnel-responsavel-error"' : '' ?>
                        >
                            <option value="">Selecione</option>
                            <?php foreach ($responsaveisOpcoes as $responsavel): ?>
                                <option value="<?= e((string) $responsavel['id']) ?>"<?= $opcaoSelecionada($valorCampo('responsavel_id', (string) $usuario->id), $responsavel['id']) ?>>
                                    <?= e(trim($responsavel['nome'] . ' ' . $responsavel['sobrenome'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($invalido('responsavel_id')): ?>
                            <p class="field__error" id="funnel-responsavel-error"><?= e($erro('responsavel_id')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= $invalido('servico_id') ? ' field--error' : '' ?>">
                        <label for="funnel-servico">Serviço</label>
                        <select
                            id="funnel-servico"
                            name="servico_id"
                            <?= $invalido('servico_id') ? 'aria-invalid="true" aria-describedby="funnel-servico-error"' : '' ?>
                        >
                            <option value="">Sem serviço</option>
                            <?php foreach ($servicosOpcoes as $servico): ?>
                                <option value="<?= e((string) $servico['id']) ?>"<?= $opcaoSelecionada($valorCampo('servico_id'), $servico['id']) ?>>
                                    <?= e($servico['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($invalido('servico_id')): ?>
                            <p class="field__error" id="funnel-servico-error"><?= e($erro('servico_id')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= $invalido('etapa') ? ' field--error' : '' ?>">
                        <label for="funnel-etapa">Etapa *</label>
                        <select
                            id="funnel-etapa"
                            name="etapa"
                            required
                            <?= $invalido('etapa') ? 'aria-invalid="true" aria-describedby="funnel-etapa-error"' : '' ?>
                        >
                            <?php foreach ($etapas as $etapa): ?>
                                <option value="<?= e($etapa['value']) ?>"<?= $opcaoSelecionada($valorCampo('etapa', $etapaPadrao), $etapa['value']) ?>>
                                    <?= e($etapa['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($invalido('etapa')): ?>
                            <p class="field__error" id="funnel-etapa-error"><?= e($erro('etapa')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= $invalido('origem') ? ' field--error' : '' ?>">
                        <label for="funnel-origem">Origem *</label>
                        <select
                            id="funnel-origem"
                            name="origem"
                            required
                            <?= $invalido('origem') ? 'aria-invalid="true" aria-describedby="funnel-origem-error"' : '' ?>
                        >
                            <option value="">Selecione</option>
                            <?php foreach ($origens as $origem): ?>
                                <option value="<?= e($origem['value']) ?>"<?= $opcaoSelecionada($valorCampo('origem'), $origem['value']) ?>>
                                    <?= e($origem['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($invalido('origem')): ?>
                            <p class="field__error" id="funnel-origem-error"><?= e($erro('origem')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= $invalido('previsao_fechamento') ? ' field--error' : '' ?>">
                        <label for="funnel-previsao">Previsão de fechamento *</label>
                        <input
                            id="funnel-previsao"
                            name="previsao_fechamento"
                            type="date"
                            value="<?= e($valorCampo('previsao_fechamento', date('Y-m-d', strtotime('+7 days')))) ?>"
                            <?= $editando !== null ? '' : 'min="' . e($hoje) . '"' ?>
                            max="<?= e($prazoMaximo) ?>"
                            required
                            <?= $invalido('previsao_fechamento') ? 'aria-invalid="true" aria-describedby="funnel-previsao-error"' : '' ?>
                        >
                        <?php if ($invalido('previsao_fechamento')): ?>
                            <p class="field__error" id="funnel-previsao-error"><?= e($erro('previsao_fechamento')) ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if ($admin): ?>
                        <div class="field<?= $invalido('valor') ? ' field--error' : '' ?>">
                            <label for="funnel-valor">Valor</label>
                            <input
                                id="funnel-valor"
                                name="valor"
                                type="text"
                                value="<?= e($valorCampo('valor')) ?>"
                                inputmode="decimal"
                                placeholder="0,00"
                                maxlength="16"
                                autocomplete="off"
                                <?= $invalido('valor') ? 'aria-invalid="true" aria-describedby="funnel-valor-error"' : '' ?>
                            >
                            <?php if ($invalido('valor')): ?>
                                <p class="field__error" id="funnel-valor-error"><?= e($erro('valor')) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="field<?= $invalido('condicao_pagamento') ? ' field--error' : '' ?>">
                        <label for="funnel-condicao">Condição de pagamento</label>
                        <input
                            id="funnel-condicao"
                            name="condicao_pagamento"
                            type="text"
                            value="<?= e($valorCampo('condicao_pagamento')) ?>"
                            maxlength="160"
                            autocomplete="off"
                            <?= $invalido('condicao_pagamento') ? 'aria-invalid="true" aria-describedby="funnel-condicao-error"' : '' ?>
                        >
                        <?php if ($invalido('condicao_pagamento')): ?>
                            <p class="field__error" id="funnel-condicao-error"><?= e($erro('condicao_pagamento')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= $invalido('concorrente') ? ' field--error' : '' ?>">
                        <label for="funnel-concorrente">Concorrente</label>
                        <input
                            id="funnel-concorrente"
                            name="concorrente"
                            type="text"
                            value="<?= e($valorCampo('concorrente')) ?>"
                            maxlength="160"
                            autocomplete="off"
                            <?= $invalido('concorrente') ? 'aria-invalid="true" aria-describedby="funnel-concorrente-error"' : '' ?>
                        >
                        <?php if ($invalido('concorrente')): ?>
                            <p class="field__error" id="funnel-concorrente-error"><?= e($erro('concorrente')) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="clients-dialog__actions">
                    <button class="btn btn--ghost" type="button" data-close-deal>Cancelar</button>
                    <button class="btn btn--primary" type="submit" data-deal-submit data-label="Salvar negócio">
                        <?= $editando !== null ? 'Salvar alterações' : 'Criar negócio' ?>
                    </button>
                </div>
            </form>
        </dialog>
    <?php endif; ?>

    <?php if ($podeExcluir): ?>
        <dialog
            class="clients-dialog clients-dialog--danger"
            id="funnel-excluir-dialog"
            data-delete-dialog
            aria-labelledby="funnel-excluir-titulo"
        >
            <form class="clients-dialog__form" method="post" action="<?= e(url('/funil/negocios')) ?>" data-delete-form>
                <?= csrf_field() ?>

                <div class="clients-dialog__head">
                    <h2 class="clients-dialog__title" id="funnel-excluir-titulo">Excluir negócio</h2>
                    <button class="clients-dialog__close" type="button" data-close-delete aria-label="Fechar"><img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="16" height="16"></button>
                </div>

                <p class="clients-dialog__text">
                    Excluir <strong data-delete-name>este negócio</strong>?
                    O card sai do funil, mas o histórico é preservado.
                </p>

                <div class="clients-dialog__actions">
                    <button class="btn btn--ghost" type="button" data-close-delete>Cancelar</button>
                    <button class="btn btn--danger" type="submit">Excluir negócio</button>
                </div>
            </form>
        </dialog>
    <?php endif; ?>
</div>
