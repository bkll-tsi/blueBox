<?php

declare(strict_types=1);

/**
 * Serviços em execução: indicadores, filtros, listagem e atualização de status.
 *
 * O colaborador recebe a tabela e os indicadores em modo somente leitura. O
 * modal de atualização só é renderizado para o administrador. Sem JavaScript,
 * o link "Atualizar status" abre a mesma página com o diálogo já visível e o
 * formulário segue por POST tradicional.
 *
 * @var \App\Models\Usuario $usuario
 * @var array<int, array<string, mixed>> $execucoes
 * @var array{em_execucao:int,concluidos_mes:int,pausados:int,atrasados:int} $contadores
 * @var int $total
 * @var int $pagina
 * @var int $totalPaginas
 * @var int $porPagina
 * @var array{status:string,responsavel:int,cliente:int,de:string,ate:string} $filtros
 * @var string $queryFiltros
 * @var array<string, string> $statusOpcoes
 * @var array<string, array<int, string>> $transicoes
 * @var array<int, array{id:int,nome:string}> $responsaveis
 * @var array<int, array{id:int,nome:string}> $clientes
 * @var array<string, string> $errors
 * @var bool $somenteLeitura
 * @var array<string, mixed>|null $atualizando
 * @var bool $abrirModal
 * @var string $retorno
 */

$temFiltros = $filtros['status'] !== ''
    || $filtros['responsavel'] > 0
    || $filtros['cliente'] > 0
    || $filtros['de'] !== ''
    || $filtros['ate'] !== '';

$plural = $total === 1 ? 'execução' : 'execuções';
$hoje = date('Y-m-d');
$erro = (string) (reset($errors) ?: '');

$comFiltros = static function (array $extra = []) use ($filtros): string {
    $query = [];

    foreach (['status', 'responsavel', 'cliente', 'de', 'ate'] as $campo) {
        $valor = $filtros[$campo];

        if ($valor !== '' && $valor !== 0) {
            $query[$campo] = (string) $valor;
        }
    }

    foreach ($extra as $campo => $valor) {
        if ($valor !== '' && $valor !== 0 && $valor !== null) {
            $query[$campo] = (string) $valor;
        }
    }

    return url('/servicos/execucao') . ($query === [] ? '' : '?' . http_build_query($query));
};

$paginationUrl = static function (int $destino) use ($comFiltros): string {
    return $comFiltros(['pagina' => $destino > 1 ? $destino : '']);
};

$statusAtualModal = is_array($atualizando) ? (string) ($atualizando['status'] ?? '') : '';
$permitidos = $transicoes[$statusAtualModal] ?? [];
$statusSelecionado = $permitidos[0] ?? $statusAtualModal;

$rotuloStatus = static function (string $status) use ($statusOpcoes): string {
    return $statusOpcoes[$status] ?? ucfirst(str_replace('_', ' ', $status));
};

$formatarData = static fn (?string $data): string => $data !== null && $data !== '' ? date_br($data) : '—';

$renderKpi = static function (string $label, string $value, string $icon): void {
    if (is_file(BASE_PATH . '/frontend/components/ui/kpi-card.php')) {
        $hint = null;
        $href = null;
        $trend = null;
        require BASE_PATH . '/frontend/components/ui/kpi-card.php';

        return;
    }
    ?>
    <article class="kpi-card">
        <span class="kpi-card__icon">
            <?php require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
        </span>
        <span class="kpi-card__label"><?= e($label) ?></span>
        <span class="kpi-card__value"><?= e($value) ?></span>
    </article>
    <?php
};
?>
<link rel="stylesheet" href="<?= e(asset('css/executions.css')) ?>">

<div
    class="executions-page"
    data-executions
    data-execution-base="<?= e(url('/servicos/execucao')) ?>"
    data-execution-transitions="<?= e((string) json_encode($transicoes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
>
    <div class="page-head executions-head">
        <div>
            <h1 class="page-title">Serviços em execução</h1>
            <p class="page-subtitle executions-count" aria-live="polite">
                <strong><?= e((string) $total) ?></strong> <?= e($plural) ?>
                <?php if ($temFiltros): ?>
                    <span class="executions-count__hint">· filtro aplicado</span>
                <?php endif; ?>
            </p>
        </div>

        <div class="executions-head__actions">
            <?php if ($somenteLeitura): ?>
                <span class="badge executions-readonly">Somente leitura</span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($erro !== ''): ?>
        <div class="alert alert--error" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>

    <section class="kpi-grid executions-kpis" aria-label="Indicadores das execuções">
        <div data-execution-counter="em_execucao">
            <?php $renderKpi('Em execução', (string) $contadores['em_execucao'], 'nav-execucoes'); ?>
        </div>

        <div data-execution-counter="concluidos_mes">
            <?php $renderKpi('Concluídos no mês', (string) $contadores['concluidos_mes'], 'check'); ?>
        </div>

        <div data-execution-counter="pausados">
            <?php $renderKpi('Pausados', (string) $contadores['pausados'], 'clock'); ?>
        </div>

        <div data-execution-counter="atrasados">
            <?php $renderKpi('Atrasados', (string) $contadores['atrasados'], 'target'); ?>
        </div>
    </section>

    <section class="executions-toolbar" aria-label="Filtros de serviços em execução">
        <form class="executions-filters" method="get" action="<?= e(url('/servicos/execucao')) ?>" role="search">
            <div class="field executions-filter">
                <label for="execucoes-status">Status</label>
                <select id="execucoes-status" name="status" data-execution-filter>
                    <option value="">Todos</option>
                    <?php foreach ($statusOpcoes as $valor => $rotulo): ?>
                        <option value="<?= e($valor) ?>"<?= $filtros['status'] === $valor ? ' selected' : '' ?>><?= e($rotulo) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field executions-filter">
                <label for="execucoes-responsavel">Responsável</label>
                <select id="execucoes-responsavel" name="responsavel" data-execution-filter>
                    <option value="">Todos</option>
                    <?php foreach ($responsaveis as $responsavel): ?>
                        <option value="<?= e((string) $responsavel['id']) ?>"<?= $filtros['responsavel'] === $responsavel['id'] ? ' selected' : '' ?>>
                            <?= e($responsavel['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field executions-filter">
                <label for="execucoes-cliente">Cliente</label>
                <select id="execucoes-cliente" name="cliente" data-execution-filter>
                    <option value="">Todos</option>
                    <?php foreach ($clientes as $cliente): ?>
                        <option value="<?= e((string) $cliente['id']) ?>"<?= $filtros['cliente'] === $cliente['id'] ? ' selected' : '' ?>>
                            <?= e($cliente['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field executions-filter executions-filter--date">
                <label for="execucoes-de">Prazo de</label>
                <input id="execucoes-de" type="date" name="de" value="<?= e($filtros['de']) ?>" data-execution-filter>
            </div>

            <div class="field executions-filter executions-filter--date">
                <label for="execucoes-ate">Prazo até</label>
                <input id="execucoes-ate" type="date" name="ate" value="<?= e($filtros['ate']) ?>" data-execution-filter>
            </div>

            <div class="executions-toolbar__actions">
                <button class="btn btn--primary" type="submit">Filtrar</button>
                <a class="btn btn--ghost" href="<?= e(url('/servicos/execucao')) ?>" data-execution-clear>Limpar</a>
            </div>
        </form>
    </section>

    <?php if ($execucoes === []): ?>
        <?php
        $title = $temFiltros ? 'Nenhum serviço encontrado' : 'Nenhum serviço em execução';
        $description = $temFiltros
            ? 'Ajuste os filtros ou limpe a seleção para ver todas as execuções.'
            : 'As execuções aparecem aqui quando um negócio com serviço é marcado como ganho.';
        $icon = 'nav-execucoes';
        $ctaLabel = $temFiltros ? 'Limpar filtros' : 'Ir para o funil';
        $ctaUrl = $temFiltros ? '/servicos/execucao' : '/funil';
        $ctaHint = null;

        if (is_file(BASE_PATH . '/frontend/components/ui/empty-state.php')) {
            require BASE_PATH . '/frontend/components/ui/empty-state.php';
        } else {
            ?>
            <div class="empty-state">
                <span class="empty-state__icon">
                    <?php require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                </span>
                <h3 class="empty-state__title"><?= e($title) ?></h3>
                <?php if ($description !== ''): ?>
                    <p class="empty-state__text"><?= e($description) ?></p>
                <?php endif; ?>
                <a class="btn btn--ghost empty-state__cta" href="<?= e(url($ctaUrl)) ?>"><?= e($ctaLabel) ?></a>
            </div>
            <?php
        }
        ?>
    <?php else: ?>
        <div class="executions-table-wrap" role="region" aria-label="Serviços em execução" tabindex="0">
            <table class="executions-table">
                <caption class="sr-only">Serviços contratados em execução nesta conta</caption>
                <thead>
                    <tr>
                        <th scope="col">Serviço</th>
                        <th scope="col">Cliente</th>
                        <th scope="col">Responsável</th>
                        <th scope="col">Início</th>
                        <th scope="col">Prazo</th>
                        <th scope="col">Status</th>
                        <th scope="col">Negócio de origem</th>
                        <th scope="col">Observações</th>
                        <?php if (!$somenteLeitura): ?>
                            <th scope="col" class="executions-table__actions">Ações</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($execucoes as $execucao): ?>
                        <?php
                        $id = (int) ($execucao['id'] ?? 0);
                        $status = (string) ($execucao['status'] ?? '');
                        $prazo = is_string($execucao['prazo'] ?? null) ? $execucao['prazo'] : null;
                        $iniciadoEm = is_string($execucao['iniciado_em'] ?? null) ? $execucao['iniciado_em'] : null;
                        $servicoNome = (string) ($execucao['servico_nome'] ?? '');
                        $clienteNome = (string) ($execucao['cliente_nome'] ?? '');
                        $responsavel = trim(
                            (string) ($execucao['responsavel_nome'] ?? '')
                            . ' '
                            . (string) ($execucao['responsavel_sobrenome'] ?? '')
                        );
                        $negocioId = (int) ($execucao['negocio_id'] ?? 0);
                        $negocioTitulo = (string) ($execucao['negocio_titulo'] ?? '');
                        $observacoes = (string) ($execucao['observacoes'] ?? '');
                        $atrasada = $prazo !== null
                            && $prazo < $hoje
                            && in_array($status, ['planejado', 'em_execucao', 'pausado'], true);
                        $abrirUrl = $comFiltros(['pagina' => $pagina > 1 ? $pagina : '', 'atualizar' => $id]);
                        ?>
                        <tr
                            data-execution-row
                            data-execution-id="<?= e((string) $id) ?>"
                            data-execution-prazo="<?= e($prazo ?? '') ?>"
                        >
                            <td>
                                <span class="executions-name"><?= e($servicoNome) ?></span>
                            </td>
                            <td><?= e($clienteNome) ?></td>
                            <td><?= e($responsavel !== '' ? $responsavel : '—') ?></td>
                            <td class="executions-date" data-execution-started><?= e($formatarData($iniciadoEm)) ?></td>
                            <td class="executions-date<?= $atrasada ? ' is-late' : '' ?>" data-execution-deadline><?= e($formatarData($prazo)) ?></td>
                            <td data-execution-status-cell>
                                <span class="executions-badge executions-badge--<?= e($status) ?>" data-execution-status-badge>
                                    <?= e($rotuloStatus($status)) ?>
                                </span>
                                <?php if ($atrasada): ?>
                                    <span class="executions-late" data-execution-late>Atrasada</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($negocioId > 0): ?>
                                    <a
                                        class="executions-link"
                                        href="<?= e(url('/funil/negocios/' . $negocioId)) ?>"
                                        data-deal-detail-open
                                        aria-haspopup="dialog"
                                    >
                                        <?= e($negocioTitulo !== '' ? $negocioTitulo : 'Negócio #' . $negocioId) ?>
                                    </a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td class="executions-notes" title="<?= e($observacoes) ?>">
                                <?= e($observacoes !== '' ? $observacoes : '—') ?>
                            </td>
                            <?php if (!$somenteLeitura): ?>
                                <td>
                                    <?php if ($status !== 'cancelado'): ?>
                                        <a
                                            class="executions-action"
                                            href="<?= e($abrirUrl) ?>"
                                            data-execution-open
                                            data-execution-id="<?= e((string) $id) ?>"
                                            data-execution-status="<?= e($status) ?>"
                                            data-execution-status-label="<?= e($rotuloStatus($status)) ?>"
                                            data-execution-servico="<?= e($servicoNome) ?>"
                                            data-execution-observacoes="<?= e($observacoes) ?>"
                                            data-execution-url="<?= e(url('/servicos/execucao/' . $id)) ?>"
                                            aria-label="Atualizar status de <?= e($servicoNome) ?>"
                                        >Atualizar status</a>
                                    <?php else: ?>
                                        <span class="executions-readonly">Encerrada</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="executions-footer">
            <p class="executions-footnote">
                <?php
                $primeiro = ($pagina - 1) * $porPagina + 1;
                $ultimo = min($total, $pagina * $porPagina);
                ?>
                Mostrando <?= e((string) $primeiro) ?>–<?= e((string) $ultimo) ?> de <?= e((string) $total) ?>.
            </p>

            <?php if ($totalPaginas > 1): ?>
                <nav class="executions-pagination" aria-label="Paginação de serviços em execução">
                    <?php if ($pagina > 1): ?>
                        <a class="executions-page-link" href="<?= e($paginationUrl($pagina - 1)) ?>" rel="prev">Anterior</a>
                    <?php else: ?>
                        <span class="executions-page-link is-disabled" aria-disabled="true">Anterior</span>
                    <?php endif; ?>

                    <span class="executions-page-current" aria-current="page">
                        Página <?= e((string) $pagina) ?> de <?= e((string) $totalPaginas) ?>
                    </span>

                    <?php if ($pagina < $totalPaginas): ?>
                        <a class="executions-page-link" href="<?= e($paginationUrl($pagina + 1)) ?>" rel="next">Próxima</a>
                    <?php else: ?>
                        <span class="executions-page-link is-disabled" aria-disabled="true">Próxima</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <p class="executions-toast" data-execution-toast role="status" aria-live="polite" hidden></p>

    <?php if (!$somenteLeitura): ?>
        <dialog
            class="executions-dialog"
            id="execucoes-dialog"
            data-execution-dialog
            aria-labelledby="execucoes-dialog-titulo"
            <?= $abrirModal ? 'open' : '' ?>
        >
            <form
                class="executions-dialog__form"
                method="post"
                action="<?= e(is_array($atualizando) ? url('/servicos/execucao/' . (int) $atualizando['id']) : url('/servicos/execucao/0')) ?>"
                data-execution-form
                data-current-status="<?= e($statusAtualModal) ?>"
            >
                <?= csrf_field() ?>
                <input type="hidden" name="retorno" value="<?= e($retorno) ?>">

                <div class="executions-dialog__head">
                    <span class="executions-dialog__icon" aria-hidden="true">
                        <img src="<?= e(asset('icons/checkSquare.png')) ?>" alt="" width="18" height="18">
                    </span>
                    <div class="executions-dialog__heading">
                        <h2 class="executions-dialog__title" id="execucoes-dialog-titulo" data-execution-dialog-title>
                            Atualizar status
                        </h2>
                        <p class="executions-dialog__subtitle" data-execution-dialog-service>
                            <?= e(is_array($atualizando) ? (string) ($atualizando['servico_nome'] ?? '') : '') ?>
                        </p>
                    </div>
                    <button class="executions-dialog__close" type="button" data-execution-close aria-label="Fechar">
                        <img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="16" height="16">
                    </button>
                </div>

                <div class="executions-dialog__body">
                    <div class="executions-dialog__current">
                        <div class="executions-dialog__current-text">
                            <span class="executions-dialog__current-label">Status atual</span>
                            <span class="executions-dialog__current-hint">A alteração ficará registrada no histórico da execução.</span>
                        </div>
                        <span
                            class="executions-badge<?= $statusAtualModal !== '' ? ' executions-badge--' . e($statusAtualModal) : '' ?>"
                            data-execution-current-badge
                            data-execution-current-label
                        ><?= e(is_array($atualizando) ? $rotuloStatus($statusAtualModal) : '—') ?></span>
                    </div>

                    <div class="field executions-dialog__field">
                        <label for="execucao-status">Novo status <span aria-hidden="true">*</span></label>
                        <select id="execucao-status" name="status" required data-execution-status-select>
                            <?php foreach ($statusOpcoes as $valor => $rotulo): ?>
                                <?php
                                $habilitado = is_array($atualizando)
                                    ? in_array($valor, $permitidos, true)
                                    : true;
                                ?>
                                <option
                                    value="<?= e($valor) ?>"
                                    <?= $statusSelecionado === $valor ? ' selected' : '' ?>
                                    <?= $habilitado ? '' : 'disabled' ?>
                                ><?= e($rotulo) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="field__help">Somente as transições permitidas para o status atual ficam disponíveis.</p>
                    </div>

                    <div class="field executions-dialog__field">
                        <label for="execucao-observacoes">Observações</label>
                        <textarea
                            id="execucao-observacoes"
                            name="observacoes"
                            rows="4"
                            maxlength="2000"
                            placeholder="Registre o contexto desta atualização (opcional)"
                            data-execution-observations
                        ><?= e(is_array($atualizando) ? (string) ($atualizando['observacoes'] ?? '') : '') ?></textarea>
                        <p class="field__help">Até 2.000 caracteres. As observações substituem o texto atual.</p>
                    </div>

                    <p class="executions-dialog__feedback" data-execution-feedback role="alert" hidden></p>
                </div>

                <div class="executions-dialog__actions">
                    <button class="btn btn--ghost" type="button" data-execution-close>Cancelar</button>
                    <button class="btn btn--primary" type="submit" data-submit-once data-label="Salvar status">
                        Salvar status
                    </button>
                </div>
            </form>
        </dialog>
    <?php endif; ?>
</div>

<script type="module" src="<?= e(asset('js/modules/executions.js')) ?>"></script>
