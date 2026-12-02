<?php

declare(strict_types=1);

use App\Models\Cliente;
use App\Support\Cnpj;

/**
 * Clientes: listagem, busca, filtros, cadastro, edição e exclusão lógica.
 *
 * @var \App\Models\Usuario $usuario
 * @var array<int, Cliente> $clientes
 * @var int $total
 * @var int $pagina
 * @var int $totalPaginas
 * @var int $porPagina
 * @var array{busca:string,nome:string,email:string,telefone:string,cidade:string} $filtros
 * @var string $ordem
 * @var string $direcao
 * @var string $queryFiltros
 * @var array<string, string> $errors
 * @var array<string, string> $old
 * @var Cliente|null $editando
 * @var Cliente|null $confirmando
 * @var bool $abrirModal
 * @var bool $somenteLeitura
 */

$plural = $total === 1 ? 'cliente' : 'clientes';
$temFiltros = array_filter($filtros, static fn (string $valor): bool => $valor !== '') !== [];
$querySufixo = $queryFiltros !== '' ? '?' . $queryFiltros : '';

$paginationUrl = static function (int $destino) use ($filtros, $ordem, $direcao): string {
    $query = array_filter($filtros, static fn (string $valor): bool => $valor !== '');

    if ($ordem !== 'nome') {
        $query['ordem'] = $ordem;
    }

    if ($direcao !== 'asc') {
        $query['dir'] = $direcao;
    }

    $query['pagina'] = (string) $destino;

    return url('/clientes') . '?' . http_build_query($query);
};

$actionUrl = static function (string $path) use ($querySufixo): string {
    return url($path) . $querySufixo;
};

$novoUrl = $paginationUrl($pagina) . '&novo=1';
$limparUrl = url('/clientes');

$formatarDocumento = static function (?string $documento): string {
    $digitos = preg_replace('/\D+/', '', (string) $documento) ?? '';

    if (strlen($digitos) === 11) {
        return substr($digitos, 0, 3) . '.' . substr($digitos, 3, 3) . '.' . substr($digitos, 6, 3)
            . '-' . substr($digitos, 9, 2);
    }

    if (strlen($digitos) === 14) {
        return Cnpj::format($digitos);
    }

    return $documento !== null && $documento !== '' ? $documento : '—';
};

$formatarTelefone = static function (?string $telefone): string {
    $digitos = preg_replace('/\D+/', '', (string) $telefone) ?? '';

    if (strlen($digitos) === 11) {
        return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 5) . '-' . substr($digitos, 7, 4);
    }

    if (strlen($digitos) === 10) {
        return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 4) . '-' . substr($digitos, 6, 4);
    }

    return $telefone !== null && $telefone !== '' ? $telefone : '—';
};

$iniciais = static function (Cliente $cliente): string {
    $partes = preg_split('/\s+/u', trim($cliente->nome)) ?: [];
    $primeira = isset($partes[0]) ? mb_substr($partes[0], 0, 1, 'UTF-8') : '';
    $segunda = isset($partes[1]) ? mb_substr($partes[1], 0, 1, 'UTF-8') : '';

    return mb_strtoupper($primeira . $segunda, 'UTF-8');
};

$valor = static function (string $campo) use ($old, $editando): string {
    if ($old !== []) {
        return (string) ($old[$campo] ?? '');
    }

    if ($editando !== null) {
        return (string) ($editando->{$campo} ?? '');
    }

    return '';
};

$erro = static fn (string $campo): string => error_for($errors, $campo);
$invalido = static fn (string $campo): bool => has_error($errors, $campo);
$erroGeral = (string) ($errors['geral'] ?? '');

$modalAberto = $abrirModal || $editando !== null;
$tituloModal = $editando !== null ? 'Editar cliente' : 'Novo cliente';
$acaoModal = $editando !== null
    ? $actionUrl('/clientes/' . $editando->id)
    : $actionUrl('/clientes');

$exclusaoAberta = $confirmando !== null;
$nomeExclusao = $confirmando?->nome ?? 'este cliente';
$acaoExclusao = $confirmando !== null
    ? $actionUrl('/clientes/' . $confirmando->id . '/excluir')
    : $actionUrl('/clientes');
?>
<link rel="stylesheet" href="<?= e(asset('css/clients.css')) ?>">

<div class="clients-page" data-clients data-client-base="<?= e(url('/clientes')) ?>">
    <div class="page-head clients-head">
        <div>
            <h1 class="page-title">Clientes</h1>
            <p class="page-subtitle clients-count" aria-live="polite">
                <strong><?= e((string) $total) ?></strong> <?= e($plural) ?>
                <?php if ($temFiltros): ?>
                    <span class="clients-count__hint">· filtro aplicado</span>
                <?php endif; ?>
            </p>
        </div>

        <div class="clients-head__actions">
            <?php if ($somenteLeitura): ?>
                <span class="badge clients-readonly">Somente leitura</span>
            <?php else: ?>
                <a class="btn btn--primary clients-new" href="<?= e($novoUrl) ?>" data-client-new>
                    <?php $icon = 'plus'; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                    <span>Novo cliente</span>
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

    <section class="clients-toolbar" aria-label="Busca e filtros de clientes">
        <form class="clients-search" method="get" action="<?= e(url('/clientes')) ?>" role="search">
            <label class="sr-only" for="clientes-busca">Buscar clientes</label>
            <span class="clients-search__icon" aria-hidden="true">
                <?php $icon = 'search'; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
            </span>
            <input
                id="clientes-busca"
                class="clients-search__input"
                type="search"
                name="busca"
                value="<?= e($filtros['busca']) ?>"
                placeholder="Buscar por nome, e-mail, telefone ou cidade"
                autocomplete="off"
                data-client-search
            >
            <?php foreach (['nome', 'email', 'telefone', 'cidade'] as $campoFiltro): ?>
                <?php if ($filtros[$campoFiltro] !== ''): ?>
                    <input type="hidden" name="<?= e($campoFiltro) ?>" value="<?= e($filtros[$campoFiltro]) ?>">
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($ordem !== 'nome'): ?>
                <input type="hidden" name="ordem" value="<?= e($ordem) ?>">
            <?php endif; ?>
            <?php if ($direcao !== 'asc'): ?>
                <input type="hidden" name="dir" value="<?= e($direcao) ?>">
            <?php endif; ?>
            <button class="btn btn--ghost clients-search__submit" type="submit">Buscar</button>
        </form>

        <details class="clients-filters"<?= $temFiltros ? ' open' : '' ?>>
            <summary class="clients-filters__summary">
                <span>Filtros</span>
                <?php if ($temFiltros): ?>
                    <span class="clients-filters__dot" aria-hidden="true"></span>
                <?php endif; ?>
            </summary>

            <form class="clients-filters__panel" method="get" action="<?= e(url('/clientes')) ?>">
                <?php if ($filtros['busca'] !== ''): ?>
                    <input type="hidden" name="busca" value="<?= e($filtros['busca']) ?>">
                <?php endif; ?>

                <div class="field">
                    <label for="filtro-nome">Nome</label>
                    <input id="filtro-nome" name="nome" type="text" value="<?= e($filtros['nome']) ?>" maxlength="160" autocomplete="off">
                </div>

                <div class="field">
                    <label for="filtro-email">E-mail</label>
                    <input id="filtro-email" name="email" type="email" value="<?= e($filtros['email']) ?>" maxlength="180" autocomplete="off">
                </div>

                <div class="field">
                    <label for="filtro-telefone">Telefone</label>
                    <input id="filtro-telefone" name="telefone" type="tel" value="<?= e($filtros['telefone']) ?>" maxlength="20" data-mask="telefone" autocomplete="off">
                </div>

                <div class="field">
                    <label for="filtro-cidade">Cidade</label>
                    <input id="filtro-cidade" name="cidade" type="text" value="<?= e($filtros['cidade']) ?>" maxlength="120" autocomplete="off">
                </div>

                <div class="field">
                    <label for="filtro-ordem">Ordenar por</label>
                    <select id="filtro-ordem" name="ordem">
                        <option value="nome"<?= $ordem === 'nome' ? ' selected' : '' ?>>Nome</option>
                        <option value="cidade"<?= $ordem === 'cidade' ? ' selected' : '' ?>>Cidade</option>
                        <option value="criado"<?= $ordem === 'criado' ? ' selected' : '' ?>>Data de cadastro</option>
                    </select>
                </div>

                <div class="field">
                    <label for="filtro-dir">Direção</label>
                    <select id="filtro-dir" name="dir">
                        <option value="asc"<?= $direcao === 'asc' ? ' selected' : '' ?>>Crescente</option>
                        <option value="desc"<?= $direcao === 'desc' ? ' selected' : '' ?>>Decrescente</option>
                    </select>
                </div>

                <div class="clients-filters__actions">
                    <button class="btn btn--primary" type="submit">Aplicar filtros</button>
                    <a class="btn btn--ghost" href="<?= e($limparUrl) ?>">Limpar filtros</a>
                </div>
            </form>
        </details>
    </section>

    <?php if ($clientes === []): ?>
        <?php
        $title = 'Nenhum cliente encontrado';
        $description = $temFiltros
            ? 'Ajuste a busca ou limpe os filtros para ver todos os clientes.'
            : ($somenteLeitura
                ? 'Nenhum cliente foi cadastrado nesta conta até agora.'
                : 'Cadastre o primeiro cliente para começar a registrar negócios.');
        $icon = 'users';
        $ctaLabel = null;
        $ctaUrl = null;
        $ctaHint = null;

        if ($temFiltros) {
            $ctaLabel = 'Limpar filtros';
            $ctaUrl = '/clientes';
        } elseif (!$somenteLeitura) {
            $ctaLabel = 'Novo cliente';
            $ctaUrl = '/clientes?novo=1';
        }

        require BASE_PATH . '/frontend/components/ui/empty-state.php';
        ?>
    <?php else: ?>
        <div class="clients-table-wrap" role="region" aria-label="Clientes cadastrados" tabindex="0">
            <table class="clients-table">
                <caption class="sr-only">Clientes cadastrados nesta conta</caption>
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">E-mail</th>
                        <th scope="col">Telefone</th>
                        <th scope="col">Documento</th>
                        <th scope="col">Cidade/UF</th>
                        <th scope="col" class="clients-table__number">Negócios</th>
                        <?php if (!$somenteLeitura): ?>
                            <th scope="col" class="clients-table__actions">Ações</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clientes as $cliente): ?>
                        <?php
                        $editarUrl = $paginationUrl($pagina) . '&editar=' . $cliente->id;
                        $excluirUrl = $paginationUrl($pagina) . '&excluir=' . $cliente->id;
                        $funilUrl = '/funil?cliente_id=' . $cliente->id;
                        $cidadeUf = trim(($cliente->cidade ?? '') . (($cliente->uf ?? '') !== '' ? '/' . $cliente->uf : ''));
                        ?>
                        <tr>
                            <td>
                                <div class="clients-identity">
                                    <span class="clients-avatar" aria-hidden="true"><?= e($iniciais($cliente)) ?></span>
                                    <span class="clients-identity__name"><?= e($cliente->nome) ?></span>
                                </div>
                            </td>
                            <td class="clients-cell--muted"><?= e($cliente->email ?? '—') ?></td>
                            <td class="clients-cell--muted"><?= e($formatarTelefone($cliente->telefone)) ?></td>
                            <td class="clients-cell--muted"><?= e($formatarDocumento($cliente->documento)) ?></td>
                            <td class="clients-cell--muted"><?= e($cidadeUf !== '' ? $cidadeUf : '—') ?></td>
                            <td class="clients-table__number">
                                <a
                                    class="clients-deals<?= $cliente->totalNegocios > 0 ? ' is-active' : '' ?>"
                                    href="<?= e(url($funilUrl)) ?>"
                                    title="Ver negócios de <?= e($cliente->nome) ?> no funil"
                                ><?= e((string) $cliente->totalNegocios) ?></a>
                            </td>
                            <?php if (!$somenteLeitura): ?>
                                <td>
                                    <div class="clients-actions">
                                        <a
                                            class="clients-action"
                                            href="<?= e($editarUrl) ?>"
                                            data-client-edit
                                            data-client-id="<?= e((string) $cliente->id) ?>"
                                            data-client-nome="<?= e($cliente->nome) ?>"
                                            data-client-email="<?= e($cliente->email ?? '') ?>"
                                            data-client-telefone="<?= e($cliente->telefone ?? '') ?>"
                                            data-client-documento="<?= e($cliente->documento ?? '') ?>"
                                            data-client-cidade="<?= e($cliente->cidade ?? '') ?>"
                                            data-client-uf="<?= e($cliente->uf ?? '') ?>"
                                            data-client-observacoes="<?= e($cliente->observacoes ?? '') ?>"
                                            aria-label="Editar <?= e($cliente->nome) ?>"
                                        >Editar</a>

                                        <a
                                            class="clients-action clients-action--danger"
                                            href="<?= e($excluirUrl) ?>"
                                            data-client-delete
                                            data-client-id="<?= e((string) $cliente->id) ?>"
                                            data-client-nome="<?= e($cliente->nome) ?>"
                                            data-client-negocios="<?= e((string) $cliente->totalNegocios) ?>"
                                            data-client-delete-url="<?= e($actionUrl('/clientes/' . $cliente->id . '/excluir')) ?>"
                                            aria-label="Excluir <?= e($cliente->nome) ?>"
                                        >Excluir</a>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="clients-footer">
            <p class="clients-footnote">
                <?php
                $primeiro = ($pagina - 1) * $porPagina + 1;
                $ultimo = min($total, $pagina * $porPagina);
                ?>
                Mostrando <?= e((string) $primeiro) ?>–<?= e((string) $ultimo) ?> de <?= e((string) $total) ?>.
            </p>

            <?php if ($totalPaginas > 1): ?>
                <nav class="clients-pagination" aria-label="Paginação de clientes">
                    <?php if ($pagina > 1): ?>
                        <a class="clients-page-link" href="<?= e($paginationUrl($pagina - 1)) ?>" rel="prev">Anterior</a>
                    <?php else: ?>
                        <span class="clients-page-link is-disabled" aria-disabled="true">Anterior</span>
                    <?php endif; ?>

                    <span class="clients-page-current" aria-current="page">
                        Página <?= e((string) $pagina) ?> de <?= e((string) $totalPaginas) ?>
                    </span>

                    <?php if ($pagina < $totalPaginas): ?>
                        <a class="clients-page-link" href="<?= e($paginationUrl($pagina + 1)) ?>" rel="next">Próxima</a>
                    <?php else: ?>
                        <span class="clients-page-link is-disabled" aria-disabled="true">Próxima</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (!$somenteLeitura): ?>
        <dialog
            class="clients-dialog"
            id="clientes-dialog"
            data-client-dialog
            data-open="<?= $modalAberto ? '1' : '0' ?>"
            aria-labelledby="clientes-dialog-titulo"
            <?= $modalAberto ? 'open' : '' ?>
        >
            <form class="clients-dialog__form" method="post" action="<?= e($acaoModal) ?>" data-client-form>
                <?= csrf_field() ?>

                <div class="clients-dialog__head">
                    <h2 class="clients-dialog__title" id="clientes-dialog-titulo" data-client-dialog-title><?= e($tituloModal) ?></h2>
                    <button class="clients-dialog__close" type="button" data-client-close aria-label="Fechar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <?php if ($erroGeral !== ''): ?>
                    <div class="alert alert--error" role="alert"><?= e($erroGeral) ?></div>
                <?php endif; ?>

                <div class="clients-form-grid">
                    <div class="field clients-field--wide<?= $invalido('nome') ? ' field--error' : '' ?>">
                        <label for="cliente-nome">Nome *</label>
                        <input
                            id="cliente-nome"
                            name="nome"
                            type="text"
                            value="<?= e($valor('nome')) ?>"
                            maxlength="160"
                            autocomplete="name"
                            required
                            <?= $invalido('nome') ? 'aria-invalid="true" aria-describedby="cliente-nome-error"' : '' ?>
                        >
                        <?php if ($invalido('nome')): ?>
                            <p class="field__error" id="cliente-nome-error"><?= e($erro('nome')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= $invalido('email') ? ' field--error' : '' ?>">
                        <label for="cliente-email">E-mail</label>
                        <input
                            id="cliente-email"
                            name="email"
                            type="email"
                            value="<?= e($valor('email')) ?>"
                            maxlength="180"
                            autocomplete="email"
                            <?= $invalido('email') ? 'aria-invalid="true" aria-describedby="cliente-email-error"' : '' ?>
                        >
                        <?php if ($invalido('email')): ?>
                            <p class="field__error" id="cliente-email-error"><?= e($erro('email')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= $invalido('telefone') ? ' field--error' : '' ?>">
                        <label for="cliente-telefone">Telefone</label>
                        <input
                            id="cliente-telefone"
                            name="telefone"
                            type="tel"
                            value="<?= e($valor('telefone')) ?>"
                            maxlength="20"
                            inputmode="numeric"
                            autocomplete="tel"
                            data-mask="telefone"
                            <?= $invalido('telefone') ? 'aria-invalid="true" aria-describedby="cliente-telefone-error"' : '' ?>
                        >
                        <?php if ($invalido('telefone')): ?>
                            <p class="field__error" id="cliente-telefone-error"><?= e($erro('telefone')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= $invalido('documento') ? ' field--error' : '' ?>">
                        <label for="cliente-documento">CPF ou CNPJ</label>
                        <input
                            id="cliente-documento"
                            name="documento"
                            type="text"
                            value="<?= e($valor('documento')) ?>"
                            maxlength="18"
                            inputmode="numeric"
                            autocomplete="off"
                            data-mask="documento"
                            <?= $invalido('documento') ? 'aria-invalid="true" aria-describedby="cliente-documento-error"' : '' ?>
                        >
                        <?php if ($invalido('documento')): ?>
                            <p class="field__error" id="cliente-documento-error"><?= e($erro('documento')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= $invalido('cidade') ? ' field--error' : '' ?>">
                        <label for="cliente-cidade">Cidade</label>
                        <input
                            id="cliente-cidade"
                            name="cidade"
                            type="text"
                            value="<?= e($valor('cidade')) ?>"
                            maxlength="120"
                            autocomplete="address-level2"
                            <?= $invalido('cidade') ? 'aria-invalid="true" aria-describedby="cliente-cidade-error"' : '' ?>
                        >
                        <?php if ($invalido('cidade')): ?>
                            <p class="field__error" id="cliente-cidade-error"><?= e($erro('cidade')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= $invalido('uf') ? ' field--error' : '' ?>">
                        <label for="cliente-uf">UF</label>
                        <input
                            id="cliente-uf"
                            name="uf"
                            type="text"
                            value="<?= e($valor('uf')) ?>"
                            maxlength="2"
                            autocomplete="address-level1"
                            placeholder="SP"
                            <?= $invalido('uf') ? 'aria-invalid="true" aria-describedby="cliente-uf-error"' : '' ?>
                        >
                        <?php if ($invalido('uf')): ?>
                            <p class="field__error" id="cliente-uf-error"><?= e($erro('uf')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field clients-field--wide<?= $invalido('observacoes') ? ' field--error' : '' ?>">
                        <label for="cliente-observacoes">Observações</label>
                        <textarea
                            id="cliente-observacoes"
                            name="observacoes"
                            rows="3"
                            maxlength="2000"
                            <?= $invalido('observacoes') ? 'aria-invalid="true" aria-describedby="cliente-observacoes-error"' : '' ?>
                        ><?= e($valor('observacoes')) ?></textarea>
                        <?php if ($invalido('observacoes')): ?>
                            <p class="field__error" id="cliente-observacoes-error"><?= e($erro('observacoes')) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="clients-dialog__actions">
                    <button class="btn btn--ghost" type="button" data-client-close>Cancelar</button>
                    <button class="btn btn--primary" type="submit" data-submit-once data-label="Salvar cliente">
                        <?= $editando !== null ? 'Salvar alterações' : 'Cadastrar cliente' ?>
                    </button>
                </div>
            </form>
        </dialog>

        <dialog
            class="clients-dialog clients-dialog--danger"
            id="clientes-excluir-dialog"
            data-delete-dialog
            data-open="<?= $exclusaoAberta ? '1' : '0' ?>"
            aria-labelledby="clientes-excluir-titulo"
            <?= $exclusaoAberta ? 'open' : '' ?>
        >
            <form class="clients-dialog__form" method="post" action="<?= e($acaoExclusao) ?>" data-delete-form>
                <?= csrf_field() ?>

                <div class="clients-dialog__head">
                    <h2 class="clients-dialog__title" id="clientes-excluir-titulo">Excluir cliente</h2>
                    <button class="clients-dialog__close" type="button" data-delete-close aria-label="Fechar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <p class="clients-dialog__text">
                    Excluir <strong data-delete-name><?= e($nomeExclusao) ?></strong>?
                    O cliente sai das listas e do select de negócios, mas o histórico é preservado.
                </p>

                <p class="clients-dialog__warning" data-delete-warning<?= ($confirmando !== null && $confirmando->totalNegocios > 0) ? '' : ' hidden' ?>>
                    <?php if ($confirmando !== null && $confirmando->totalNegocios > 0): ?>
                        Este cliente possui <?= e((string) $confirmando->totalNegocios) ?>
                        <?= $confirmando->totalNegocios === 1 ? 'negócio vinculado' : 'negócios vinculados' ?>
                        e não poderá ser excluído.
                    <?php endif; ?>
                </p>

                <div class="clients-dialog__actions">
                    <button class="btn btn--ghost" type="button" data-delete-close>Cancelar</button>
                    <button class="btn btn--danger" type="submit" data-submit-once data-label="Excluir cliente">Excluir cliente</button>
                </div>
            </form>
        </dialog>
    <?php endif; ?>
</div>

<script type="module" src="<?= e(asset('js/modules/clients.js')) ?>"></script>
