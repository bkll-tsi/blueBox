<?php

declare(strict_types=1);

use App\Support\Money;

/**
 * Catálogo de serviços: listagem, busca, filtros, cadastro, edição, ativação
 * e exclusão lógica. O colaborador vê somente leitura, sem valor de
 * referência e sem ações.
 *
 * @var \App\Models\Usuario $usuario
 * @var array<int, array<string, mixed>> $servicos
 * @var int $total
 * @var int $pagina
 * @var int $totalPaginas
 * @var int $porPagina
 * @var array{busca:string,status:string} $filtros
 * @var string $ordem
 * @var string $direcao
 * @var string $queryFiltros
 * @var array<string, string> $errors
 * @var array<string, string> $old
 * @var array<string, mixed>|null $editando
 * @var array<string, mixed>|null $confirmando
 * @var bool $abrirModal
 * @var bool $somenteLeitura
 */

$plural = $total === 1 ? 'serviço' : 'serviços';
$temFiltros = $filtros['busca'] !== '' || $filtros['status'] !== 'todos';
$querySufixo = $queryFiltros !== '' ? '?' . $queryFiltros : '';

$paginationUrl = static function (int $destino) use ($filtros, $ordem, $direcao): string {
    $query = array_filter(
        $filtros,
        static fn (string $valor): bool => $valor !== '' && $valor !== 'todos'
    );

    if ($ordem !== 'nome') {
        $query['ordem'] = $ordem;
    }

    if ($direcao !== 'asc') {
        $query['dir'] = $direcao;
    }

    $query['pagina'] = (string) $destino;

    return url('/servicos') . '?' . http_build_query($query);
};

$actionUrl = static function (string $path) use ($querySufixo): string {
    return url($path) . $querySufixo;
};

$novoUrl = $paginationUrl($pagina) . '&novo=1';
$limparUrl = url('/servicos');

$valorCampo = static function (string $campo, string $default = '') use ($old, $editando): string {
    if ($old !== []) {
        return (string) ($old[$campo] ?? $default);
    }

    if ($editando === null) {
        return $default;
    }

    if ($campo === 'valor_referencia') {
        $centavos = $editando['valor_referencia_centavos'] ?? null;

        return Money::input(is_int($centavos) ? $centavos : null);
    }

    if ($campo === 'ativo') {
        return ((bool) ($editando['ativo'] ?? true)) ? '1' : '0';
    }

    return (string) ($editando[$campo] ?? $default);
};

$erro = static fn (string $campo): string => error_for($errors, $campo);
$invalido = static fn (string $campo): bool => has_error($errors, $campo);
$erroGeral = (string) ($errors['geral'] ?? '');

$modalAberto = $abrirModal || $editando !== null;
$tituloModal = $editando !== null ? 'Editar serviço' : 'Novo serviço';
$acaoModal = $editando !== null
    ? $actionUrl('/servicos/' . (int) $editando['id'])
    : $actionUrl('/servicos');

$exclusaoAberta = $confirmando !== null;
$nomeExclusao = (string) ($confirmando['nome'] ?? 'este serviço');
$acaoExclusao = $confirmando !== null
    ? $actionUrl('/servicos/' . (int) $confirmando['id'] . '/excluir')
    : $actionUrl('/servicos');
?>
<link rel="stylesheet" href="<?= e(asset('css/services.css')) ?>">

<div class="services-page" data-services data-service-base="<?= e(url('/servicos')) ?>">
    <div class="page-head services-head">
        <div>
            <h1 class="page-title">Catálogo de serviços</h1>
            <p class="page-subtitle services-count" aria-live="polite">
                <strong><?= e((string) $total) ?></strong> <?= e($plural) ?>
                <?php if ($temFiltros): ?>
                    <span class="services-count__hint">· filtro aplicado</span>
                <?php endif; ?>
            </p>
        </div>

        <div class="services-head__actions">
            <?php if ($somenteLeitura): ?>
                <span class="badge services-readonly">Somente leitura</span>
            <?php else: ?>
                <a class="btn btn--primary services-new" href="<?= e($novoUrl) ?>" data-service-new>
                    <?php $icon = 'plus'; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                    <span>Novo serviço</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($erroGeral !== ''): ?>
        <div class="alert alert--error" role="alert"><?= e($erroGeral) ?></div>
    <?php endif; ?>

    <?php if (isset($errors['pagina'])): ?>
        <div class="alert alert--warning" role="alert"><?= e((string) $errors['pagina']) ?></div>
    <?php endif; ?>

    <section class="services-toolbar" aria-label="Busca e filtros de serviços">
        <form class="services-filters" method="get" action="<?= e(url('/servicos')) ?>" role="search">
            <div class="services-search">
                <label class="sr-only" for="servicos-busca">Buscar serviços</label>
                <span class="services-search__icon" aria-hidden="true">
                    <?php $icon = 'search'; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                </span>
                <input
                    id="servicos-busca"
                    class="services-search__input"
                    type="search"
                    name="busca"
                    value="<?= e($filtros['busca']) ?>"
                    placeholder="Buscar por nome do serviço"
                    autocomplete="off"
                    data-service-search
                >
            </div>

            <div class="field services-filter">
                <label for="servicos-status">Status</label>
                <select id="servicos-status" name="status" data-service-status>
                    <option value="todos"<?= $filtros['status'] === 'todos' ? ' selected' : '' ?>>Todos</option>
                    <option value="ativos"<?= $filtros['status'] === 'ativos' ? ' selected' : '' ?>>Ativos</option>
                    <option value="inativos"<?= $filtros['status'] === 'inativos' ? ' selected' : '' ?>>Inativos</option>
                </select>
            </div>

            <div class="field services-filter">
                <label for="servicos-ordem">Ordenar por</label>
                <select id="servicos-ordem" name="ordem">
                    <option value="nome"<?= $ordem === 'nome' ? ' selected' : '' ?>>Nome</option>
                    <option value="criado"<?= $ordem === 'criado' ? ' selected' : '' ?>>Data de cadastro</option>
                </select>
            </div>

            <div class="field services-filter services-filter--short">
                <label for="servicos-dir">Direção</label>
                <select id="servicos-dir" name="dir">
                    <option value="asc"<?= $direcao === 'asc' ? ' selected' : '' ?>>Crescente</option>
                    <option value="desc"<?= $direcao === 'desc' ? ' selected' : '' ?>>Decrescente</option>
                </select>
            </div>

            <div class="services-toolbar__actions">
                <button class="btn btn--primary" type="submit">Buscar</button>
                <a class="btn btn--ghost" href="<?= e($limparUrl) ?>" data-service-clear>Limpar</a>
            </div>
        </form>
    </section>

    <?php if ($servicos === []): ?>
        <?php
        $title = $temFiltros ? 'Nenhum serviço encontrado' : 'Nenhum serviço cadastrado';
        $description = $temFiltros
            ? 'Ajuste a busca ou limpe os filtros para ver todos os serviços.'
            : ($somenteLeitura
                ? 'Nenhum serviço foi cadastrado nesta conta até agora.'
                : 'Cadastre o primeiro serviço para agilizar novos negócios.');
        $icon = 'nav-servicos';
        $ctaLabel = null;
        $ctaUrl = null;
        $ctaHint = null;

        if ($temFiltros) {
            $ctaLabel = 'Limpar filtros';
            $ctaUrl = '/servicos';
        } elseif (!$somenteLeitura) {
            $ctaLabel = 'Novo serviço';
            $ctaUrl = '/servicos?novo=1';
        }

        if (is_file(BASE_PATH . '/frontend/components/ui/empty-state.php')) {
            require BASE_PATH . '/frontend/components/ui/empty-state.php';
        } else {
            // A base pode não ter o componente compartilhado versionado ainda.
            ?>
            <div class="empty-state">
                <span class="empty-state__icon">
                    <?php require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                </span>
                <h3 class="empty-state__title"><?= e($title) ?></h3>
                <?php if ($description !== ''): ?>
                    <p class="empty-state__text"><?= e($description) ?></p>
                <?php endif; ?>
                <?php if ($ctaLabel !== null && $ctaUrl !== null): ?>
                    <a class="btn btn--ghost empty-state__cta" href="<?= e(url($ctaUrl)) ?>"><?= e($ctaLabel) ?></a>
                <?php elseif ($ctaLabel !== null && $ctaHint !== null): ?>
                    <span class="btn btn--ghost empty-state__cta is-disabled" aria-disabled="true" title="<?= e($ctaHint) ?>"><?= e($ctaLabel) ?></span>
                <?php endif; ?>
            </div>
            <?php
        }
        ?>
    <?php else: ?>
        <div class="services-table-wrap" role="region" aria-label="Serviços cadastrados" tabindex="0">
            <table class="services-table">
                <caption class="sr-only">Catálogo de serviços desta conta</caption>
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">Descrição</th>
                        <?php if (!$somenteLeitura): ?>
                            <th scope="col" class="services-table__number">Valor de referência</th>
                        <?php endif; ?>
                        <th scope="col">Status</th>
                        <?php if (!$somenteLeitura): ?>
                            <th scope="col" class="services-table__actions">Ações</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($servicos as $servico): ?>
                        <?php
                        $id = (int) ($servico['id'] ?? 0);
                        $nome = (string) ($servico['nome'] ?? '');
                        $descricao = (string) ($servico['descricao'] ?? '');
                        $ativo = (bool) ($servico['ativo'] ?? false);
                        $valorCentavos = $servico['valor_referencia_centavos'] ?? null;
                        $editarUrl = $paginationUrl($pagina) . '&editar=' . $id;
                        $excluirUrl = $paginationUrl($pagina) . '&excluir=' . $id;
                        ?>
                        <tr>
                            <td>
                                <span class="services-name"><?= e($nome) ?></span>
                            </td>
                            <td class="services-desc"><?= e($descricao !== '' ? $descricao : '—') ?></td>
                            <?php if (!$somenteLeitura): ?>
                                <td class="services-table__number services-money">
                                    <?= e(Money::format(is_int($valorCentavos) ? $valorCentavos : null)) ?>
                                </td>
                            <?php endif; ?>
                            <td>
                                <span class="services-badge services-badge--<?= $ativo ? 'active' : 'inactive' ?>">
                                    <?= $ativo ? 'Ativo' : 'Inativo' ?>
                                </span>
                            </td>
                            <?php if (!$somenteLeitura): ?>
                                <td>
                                    <div class="services-actions">
                                        <a
                                            class="services-action"
                                            href="<?= e($editarUrl) ?>"
                                            data-service-edit
                                            data-service-id="<?= e((string) $id) ?>"
                                            data-service-nome="<?= e($nome) ?>"
                                            data-service-descricao="<?= e($descricao) ?>"
                                            data-service-valor="<?= e(Money::input(is_int($valorCentavos) ? $valorCentavos : null)) ?>"
                                            data-service-ativo="<?= $ativo ? '1' : '0' ?>"
                                            aria-label="Editar <?= e($nome) ?>"
                                        >Editar</a>

                                        <a
                                            class="services-action services-action--danger"
                                            href="<?= e($excluirUrl) ?>"
                                            data-service-delete
                                            data-service-id="<?= e((string) $id) ?>"
                                            data-service-nome="<?= e($nome) ?>"
                                            data-service-delete-url="<?= e($actionUrl('/servicos/' . $id . '/excluir')) ?>"
                                            aria-label="Excluir <?= e($nome) ?>"
                                        >Excluir</a>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="services-footer">
            <p class="services-footnote">
                <?php
                $primeiro = ($pagina - 1) * $porPagina + 1;
                $ultimo = min($total, $pagina * $porPagina);
                ?>
                Mostrando <?= e((string) $primeiro) ?>–<?= e((string) $ultimo) ?> de <?= e((string) $total) ?>.
            </p>

            <?php if ($totalPaginas > 1): ?>
                <nav class="services-pagination" aria-label="Paginação de serviços">
                    <?php if ($pagina > 1): ?>
                        <a class="services-page-link" href="<?= e($paginationUrl($pagina - 1)) ?>" rel="prev">Anterior</a>
                    <?php else: ?>
                        <span class="services-page-link is-disabled" aria-disabled="true">Anterior</span>
                    <?php endif; ?>

                    <span class="services-page-current" aria-current="page">
                        Página <?= e((string) $pagina) ?> de <?= e((string) $totalPaginas) ?>
                    </span>

                    <?php if ($pagina < $totalPaginas): ?>
                        <a class="services-page-link" href="<?= e($paginationUrl($pagina + 1)) ?>" rel="next">Próxima</a>
                    <?php else: ?>
                        <span class="services-page-link is-disabled" aria-disabled="true">Próxima</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (!$somenteLeitura): ?>
        <dialog
            class="services-dialog"
            id="servicos-dialog"
            data-service-dialog
            data-open="<?= $modalAberto ? '1' : '0' ?>"
            aria-labelledby="servicos-dialog-titulo"
            <?= $modalAberto ? 'open' : '' ?>
        >
            <form class="services-dialog__form" method="post" action="<?= e($acaoModal) ?>" data-service-form>
                <?= csrf_field() ?>

                <div class="services-dialog__head">
                    <h2 class="services-dialog__title" id="servicos-dialog-titulo" data-service-dialog-title><?= e($tituloModal) ?></h2>
                    <button class="services-dialog__close" type="button" data-service-close aria-label="Fechar">
                        <img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="16" height="16">
                    </button>
                </div>

                <?php if ($erroGeral !== ''): ?>
                    <div class="alert alert--error" role="alert"><?= e($erroGeral) ?></div>
                <?php endif; ?>

                <div class="services-form-grid">
                    <div class="field services-field--wide<?= $invalido('nome') ? ' field--error' : '' ?>">
                        <label for="servico-nome">Nome *</label>
                        <input
                            id="servico-nome"
                            name="nome"
                            type="text"
                            value="<?= e($valorCampo('nome')) ?>"
                            maxlength="120"
                            autocomplete="off"
                            required
                            <?= $invalido('nome') ? 'aria-invalid="true" aria-describedby="servico-nome-error"' : '' ?>
                        >
                        <?php if ($invalido('nome')): ?>
                            <p class="field__error" id="servico-nome-error"><?= e($erro('nome')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field services-field--wide<?= $invalido('descricao') ? ' field--error' : '' ?>">
                        <label for="servico-descricao">Descrição</label>
                        <textarea
                            id="servico-descricao"
                            name="descricao"
                            rows="3"
                            maxlength="2000"
                            <?= $invalido('descricao') ? 'aria-invalid="true" aria-describedby="servico-descricao-error"' : '' ?>
                        ><?= e($valorCampo('descricao')) ?></textarea>
                        <?php if ($invalido('descricao')): ?>
                            <p class="field__error" id="servico-descricao-error"><?= e($erro('descricao')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= $invalido('valor_referencia') ? ' field--error' : '' ?>">
                        <label for="servico-valor">Valor de referência</label>
                        <input
                            id="servico-valor"
                            name="valor_referencia"
                            type="text"
                            value="<?= e($valorCampo('valor_referencia')) ?>"
                            inputmode="decimal"
                            autocomplete="off"
                            placeholder="0,00"
                            data-mask="money"
                            <?= $invalido('valor_referencia') ? 'aria-invalid="true" aria-describedby="servico-valor-error"' : '' ?>
                        >
                        <p class="field__help">Opcional. Formato em reais, com duas casas.</p>
                        <?php if ($invalido('valor_referencia')): ?>
                            <p class="field__error" id="servico-valor-error"><?= e($erro('valor_referencia')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= $invalido('ativo') ? ' field--error' : '' ?>">
                        <?php
                        $statusAtivo = $valorCampo('ativo', '1') === '0' ? '0' : '1';
                        $statusAtivoRotulo = $statusAtivo === '0' ? 'Inativo' : 'Ativo';
                        ?>
                        <label id="servico-ativo-label" for="servico-ativo">Status</label>

                        <div class="services-select" data-service-active-select>
                            <select
                                id="servico-ativo"
                                name="ativo"
                                class="services-select__native"
                                data-service-active-native
                                <?= $invalido('ativo') ? 'aria-invalid="true" aria-describedby="servico-ativo-error"' : '' ?>
                            >
                                <option value="1"<?= $statusAtivo === '1' ? ' selected' : '' ?>>Ativo</option>
                                <option value="0"<?= $statusAtivo === '0' ? ' selected' : '' ?>>Inativo</option>
                            </select>

                            <div
                                class="services-select__control"
                                data-service-active-toggle
                                role="combobox"
                                tabindex="0"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                                aria-labelledby="servico-ativo-label"
                                aria-controls="servico-ativo-list"
                                <?= $invalido('ativo') ? 'aria-invalid="true" aria-describedby="servico-ativo-error"' : '' ?>
                            >
                                <input
                                    id="servico-ativo-display"
                                    class="services-select__value"
                                    type="text"
                                    value="<?= e($statusAtivoRotulo) ?>"
                                    readonly
                                    tabindex="-1"
                                    aria-readonly="true"
                                    data-service-active-display
                                >
                                <span class="services-select__chevron" aria-hidden="true"></span>
                            </div>

                            <div class="services-select__panel" data-service-active-panel hidden>
                                <div
                                    class="services-select__list"
                                    id="servico-ativo-list"
                                    role="listbox"
                                    aria-labelledby="servico-ativo-label"
                                    data-service-active-list
                                ></div>
                            </div>
                        </div>

                        <?php if ($invalido('ativo')): ?>
                            <p class="field__error" id="servico-ativo-error"><?= e($erro('ativo')) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="services-dialog__actions">
                    <button class="btn btn--ghost" type="button" data-service-close>Cancelar</button>
                    <button class="btn btn--primary" type="submit" data-submit-once data-label="Salvar serviço">
                        <?= $editando !== null ? 'Salvar alterações' : 'Cadastrar serviço' ?>
                    </button>
                </div>
            </form>
        </dialog>

        <dialog
            class="services-dialog services-dialog--danger"
            id="servicos-excluir-dialog"
            data-service-delete-dialog
            data-open="<?= $exclusaoAberta ? '1' : '0' ?>"
            aria-labelledby="servicos-excluir-titulo"
            <?= $exclusaoAberta ? 'open' : '' ?>
        >
            <form class="services-dialog__form" method="post" action="<?= e($acaoExclusao) ?>" data-service-delete-form>
                <?= csrf_field() ?>

                <div class="services-dialog__head">
                    <h2 class="services-dialog__title" id="servicos-excluir-titulo">Excluir serviço</h2>
                    <button class="services-dialog__close" type="button" data-service-delete-close aria-label="Fechar">
                        <img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="16" height="16">
                    </button>
                </div>

                <p class="services-dialog__text">
                    Excluir <strong data-service-delete-name><?= e($nomeExclusao) ?></strong>?
                    O serviço sai das listas e do select de novos negócios.
                    Negócios e execuções vinculados permanecem no histórico.
                </p>

                <p class="services-dialog__warning">
                    Esta é uma exclusão lógica: o histórico não é apagado.
                </p>

                <div class="services-dialog__actions">
                    <button class="btn btn--ghost" type="button" data-service-delete-close>Cancelar</button>
                    <button class="btn btn--danger" type="submit" data-submit-once data-label="Excluir serviço">Excluir serviço</button>
                </div>
            </form>
        </dialog>
    <?php endif; ?>
</div>

<script type="module" src="<?= e(asset('js/modules/services.js')) ?>"></script>
