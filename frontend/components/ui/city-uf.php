<?php

declare(strict_types=1);

/**
 * Campos de Cidade e UF com busca de municípios.
 *
 * Reproduz o comportamento do cadastro ("Sobre a sua empresa"): a cidade é
 * escolhida em uma lista pesquisável e a UF é preenchida automaticamente.
 * O nome do município e a UF seguem em inputs ocultos para o POST tradicional.
 *
 * @var string $cidadeId
 * @var string $cidadeNome
 * @var string $cidadeValor
 * @var string $ufId
 * @var string $ufNome
 * @var string $ufValor
 * @var string $cidadeErro
 * @var string $ufErro
 * @var bool $desabilitado
 * @var bool $mostrarUf
 * @var bool $ocuparLinhaInteira
 */

$cidadeId = $cidadeId ?? 'cidade';
$cidadeNome = $cidadeNome ?? 'cidade';
$cidadeValor = (string) ($cidadeValor ?? '');
$ufId = $ufId ?? 'uf';
$ufNome = $ufNome ?? 'uf';
$ufValor = (string) ($ufValor ?? '');
$cidadeErro = (string) ($cidadeErro ?? '');
$ufErro = (string) ($ufErro ?? '');
$desabilitado = (bool) ($desabilitado ?? false);
$mostrarUf = (bool) ($mostrarUf ?? true);
$ocuparLinhaInteira = (bool) ($ocuparLinhaInteira ?? true);

$cidadeErroId = $cidadeId . '-error';
$ufErroId = $ufId . '-error';
$buscaId = $cidadeId . '-busca';
$listaId = $cidadeId . '-lista';
$disabledAttr = $desabilitado ? ' disabled' : '';
$classes = 'city-uf' . ($ocuparLinhaInteira ? ' city-uf--wide' : '') . (!$mostrarUf ? ' city-uf--single' : '');
?>
<link rel="stylesheet" href="<?= e(asset('css/city-uf.css')) ?>">

<div
    class="<?= e($classes) ?>"
    data-city-uf
    data-source-url="<?= e(asset('data/municipios.json')) ?>"
>
    <div class="field city-uf__field<?= $cidadeErro !== '' ? ' field--error' : '' ?>">
        <label for="<?= e($cidadeId) ?>">Cidade</label>

        <div class="city-uf__control">
            <input
                id="<?= e($cidadeId) ?>"
                type="text"
                value="<?= e($cidadeValor) ?>"
                placeholder="São Paulo"
                readonly
                autocomplete="off"
                data-city-uf-city-display
                aria-haspopup="listbox"
                aria-expanded="false"
                aria-controls="<?= e($listaId) ?>"
                <?= $cidadeErro !== '' ? 'aria-invalid="true" aria-describedby="' . e($cidadeErroId) . '"' : '' ?>
                <?= $disabledAttr ?>
            >
            <span class="city-uf__chevron" aria-hidden="true"></span>
        </div>

        <input
            type="hidden"
            name="<?= e($cidadeNome) ?>"
            value="<?= e($cidadeValor) ?>"
            data-city-uf-city-hidden
            <?= $disabledAttr ?>
        >

        <p class="field__error" id="<?= e($cidadeErroId) ?>" role="alert" <?= $cidadeErro === '' ? 'hidden' : '' ?>>
            <?= e($cidadeErro !== '' ? $cidadeErro : 'Informe a cidade.') ?>
        </p>

        <div class="city-uf__panel" data-city-uf-panel hidden>
            <div class="city-uf__search-wrap">
                <label class="sr-only" for="<?= e($buscaId) ?>">Buscar cidade</label>
                <input
                    class="city-uf__search"
                    id="<?= e($buscaId) ?>"
                    type="text"
                    placeholder="Buscar cidade..."
                    autocomplete="off"
                    data-city-uf-search
                    <?= $disabledAttr ?>
                >
            </div>
            <div
                class="city-uf__list"
                id="<?= e($listaId) ?>"
                role="listbox"
                aria-label="Cidades"
                data-city-uf-list
            ></div>
        </div>
    </div>

    <?php if ($mostrarUf): ?>
    <div class="field city-uf__uf-field<?= $ufErro !== '' ? ' field--error' : '' ?>">
        <label for="<?= e($ufId) ?>">UF</label>
        <input
            id="<?= e($ufId) ?>"
            type="text"
            value="<?= e($ufValor) ?>"
            placeholder="UF"
            readonly
            autocomplete="off"
            data-city-uf-uf-display
            aria-readonly="true"
            <?= $ufErro !== '' ? 'aria-invalid="true" aria-describedby="' . e($ufErroId) . '"' : '' ?>
            <?= $disabledAttr ?>
        >
        <input
            type="hidden"
            name="<?= e($ufNome) ?>"
            value="<?= e($ufValor) ?>"
            data-city-uf-uf-hidden
            <?= $disabledAttr ?>
        >
        <p class="field__error" id="<?= e($ufErroId) ?>" role="alert" <?= $ufErro === '' ? 'hidden' : '' ?>>
            <?= e($ufErro !== '' ? $ufErro : 'Selecione a UF.') ?>
        </p>
    </div>
    <?php endif; ?>
</div>
