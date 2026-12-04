<?php

declare(strict_types=1);

use App\Support\Enums;

/** @var array<string, string> $errors */
/** @var array<string, mixed> $old */
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$firstError = first_error_field($errors);
$generalError = (string) ($errors['geral'] ?? '');
$porte = (string) ($old['porte'] ?? 'MEI');
$ramos = Enums::ramos();
$ramo = Enums::normalizeRamo((string) ($old['ramo_atividade'] ?? ''));
if ($ramo !== '' && !in_array($ramo, $ramos, true)) {
    $ramo = '';
}
$cidade = (string) ($old['cidade'] ?? '');
$uf = (string) ($old['uf'] ?? '');
$segmento = (string) ($old['segmento'] ?? '');
$segmentos = [
    'Alimentação',
    'Beleza',
    'Comércio Eletrônico',
    'Consultoria',
    'Imobiliário',
    'Logística',
    'Pet Shop',
    'Saúde',
    'Tecnologia',
    'Vestuário',
];
if ($segmento !== '' && !in_array($segmento, $segmentos, true)) {
    $segmentos[] = $segmento;
}
$authVariant = 'signup';
$porteHints = [
    'MEI' => 'MEI - Faturamento máximo de R$81.000,00 por ano.',
    'ME' => 'ME - Faturamento até R$360.000,00 por ano.',
    'EPP' => 'EPP - Faturamento acima de R$360.000,00 por ano.',
];
?>
<?php require BASE_PATH . '/frontend/components/auth/progress.php'; ?>

<div class="signup-heading">
    <h1 class="signup-title" id="auth-title">Sobre a sua empresa</h1>
    <p class="signup-subtitle">Personaliza seu CRM desde o primeiro dia.</p>
</div>

<?php if ($generalError !== ''): ?>
    <p class="signup-general-error" role="alert"><?= e($generalError) ?></p>
<?php endif; ?>

<form class="signup-form" method="post" action="<?= e(url('/cadastro/empresa')) ?>" novalidate>
    <?= csrf_field() ?>

    <div class="signup-grid-2">
        <div class="signup-field<?= has_error($errors, 'cnpj') ? ' signup-field--error' : '' ?>">
            <label class="signup-label" for="cnpj">CNPJ</label>
            <div class="signup-control">
                <span class="signup-icon signup-icon--id" aria-hidden="true"></span>
                <input
                    id="cnpj"
                    name="cnpj"
                    type="text"
                    value="<?= e($old['cnpj'] ?? '') ?>"
                    maxlength="18"
                    autocomplete="off"
                    inputmode="numeric"
                    placeholder="00.000.000/0000-00"
                    data-mask="cnpj"
                    data-signup-validate="cnpj"
                    <?= $firstError === 'cnpj' ? 'autofocus' : '' ?>
                    <?= has_error($errors, 'cnpj') ? 'aria-invalid="true"' : '' ?>
                    aria-describedby="cnpj-error"
                >
            </div>
            <p class="signup-error" id="cnpj-error" role="alert" data-signup-error<?= has_error($errors, 'cnpj') ? '' : ' hidden' ?>><?= e(has_error($errors, 'cnpj') ? error_for($errors, 'cnpj') : 'CNPJ inválido.') ?></p>
        </div>

        <div class="signup-field<?= has_error($errors, 'nome_empresa') ? ' signup-field--error' : '' ?>">
            <label class="signup-label" for="nome_empresa">Razão social</label>
            <div class="signup-control">
                <span class="signup-icon signup-icon--building" aria-hidden="true"></span>
                <input
                    id="nome_empresa"
                    name="nome_empresa"
                    type="text"
                    value="<?= e($old['nome_empresa'] ?? '') ?>"
                    placeholder="Blue Box Ltda."
                    maxlength="160"
                    autocomplete="organization"
                    data-signup-validate="companyName"
                    <?= $firstError === 'nome_empresa' ? 'autofocus' : '' ?>
                    <?= has_error($errors, 'nome_empresa') ? 'aria-invalid="true"' : '' ?>
                    aria-describedby="nome_empresa-error"
                >
            </div>
            <p class="signup-error" id="nome_empresa-error" role="alert" data-signup-error<?= has_error($errors, 'nome_empresa') ? '' : ' hidden' ?>><?= e(has_error($errors, 'nome_empresa') ? error_for($errors, 'nome_empresa') : 'Informe o nome da empresa.') ?></p>
        </div>
    </div>

    <div class="signup-grid-2">
        <div class="signup-field<?= has_error($errors, 'segmento') ? ' signup-field--error' : '' ?>">
            <label class="signup-label" id="segmento-label">Segmento</label>
            <div
                class="signup-dropdown"
                data-dropdown
                data-signup-select="segment"
            >
                <div
                    class="signup-control signup-dropdown__control"
                    data-dropdown-toggle
                    role="combobox"
                    tabindex="0"
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    aria-labelledby="segmento-label"
                    aria-describedby="segmento-error"
                    <?= has_error($errors, 'segmento') ? 'aria-invalid="true"' : '' ?>
                >
                    <input
                        class="signup-dropdown__value"
                        type="text"
                        value="<?= e($segmento) ?>"
                        placeholder="Selecione"
                        readonly
                        tabindex="-1"
                        autocomplete="off"
                    >
                    <span class="signup-icon signup-icon--chevron" aria-hidden="true"></span>
                </div>
                <input type="hidden" name="segmento" value="<?= e($segmento) ?>" data-dropdown-hidden>
                <div class="signup-dropdown__panel" data-dropdown-panel hidden>
                    <div class="signup-dropdown__list" role="listbox" aria-labelledby="segmento-label">
                        <?php foreach ($segmentos as $item): ?>
                            <button
                                class="signup-dropdown__option<?= $segmento === $item ? ' is-selected' : '' ?>"
                                type="button"
                                role="option"
                                aria-selected="<?= $segmento === $item ? 'true' : 'false' ?>"
                                data-dropdown-option
                                data-value="<?= e($item) ?>"
                            ><?= e($item) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php if (has_error($errors, 'segmento')): ?>
                <p class="signup-error" id="segmento-error" role="alert" data-signup-error><?= e(error_for($errors, 'segmento')) ?></p>
            <?php else: ?>
                <p class="signup-error" id="segmento-error" role="alert" data-signup-error hidden>Selecione o segmento.</p>
            <?php endif; ?>
        </div>

        <div class="signup-field<?= has_error($errors, 'ramo_atividade') ? ' signup-field--error' : '' ?>">
            <label class="signup-label" id="ramo-label">Ramo de atividade</label>
            <div class="signup-dropdown" data-dropdown data-signup-select="ramo">
                <div
                    class="signup-control signup-dropdown__control"
                    data-dropdown-toggle
                    role="combobox"
                    tabindex="0"
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    aria-labelledby="ramo-label"
                    aria-describedby="ramo_atividade-error"
                    <?= has_error($errors, 'ramo_atividade') ? 'aria-invalid="true"' : '' ?>
                >
                    <input
                        class="signup-dropdown__value"
                        type="text"
                        value="<?= e($ramo) ?>"
                        placeholder="Selecione"
                        readonly
                        tabindex="-1"
                        autocomplete="off"
                    >
                    <span class="signup-icon signup-icon--chevron" aria-hidden="true"></span>
                </div>
                <input type="hidden" name="ramo_atividade" value="<?= e($ramo) ?>" data-dropdown-hidden>
                <div class="signup-dropdown__panel" data-dropdown-panel hidden>
                    <div class="signup-dropdown__list" role="listbox" aria-labelledby="ramo-label">
                        <?php foreach ($ramos as $item): ?>
                            <button
                                class="signup-dropdown__option<?= $ramo === $item ? ' is-selected' : '' ?>"
                                type="button"
                                role="option"
                                aria-selected="<?= $ramo === $item ? 'true' : 'false' ?>"
                                data-dropdown-option
                                data-value="<?= e($item) ?>"
                            ><?= e($item) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php if (has_error($errors, 'ramo_atividade')): ?>
                <p class="signup-error" id="ramo_atividade-error" role="alert" data-signup-error><?= e(error_for($errors, 'ramo_atividade')) ?></p>
            <?php else: ?>
                <p class="signup-error" id="ramo_atividade-error" role="alert" data-signup-error hidden>Selecione o ramo de atividade.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="signup-field<?= has_error($errors, 'porte') ? ' signup-field--error' : '' ?>">
        <label class="signup-label" id="porte-label">Porte da empresa</label>
        <div class="signup-porte" role="radiogroup" aria-labelledby="porte-label">
            <?php foreach (Enums::portes() as $item): ?>
                <label>
                    <input
                        type="radio"
                        name="porte"
                        value="<?= e($item) ?>"
                        data-hint="<?= e($porteHints[$item] ?? '') ?>"
                        <?= $porte === $item ? 'checked' : '' ?>
                        <?= $firstError === 'porte' ? 'autofocus' : '' ?>
                        <?= has_error($errors, 'porte') ? 'aria-invalid="true" aria-describedby="porte-error"' : '' ?>
                    >
                    <span><?= e($item) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <p class="signup-porte__hint" data-porte-hint><?= e($porteHints[$porte] ?? $porteHints['MEI']) ?></p>
        <?php if (has_error($errors, 'porte')): ?>
            <p class="signup-error" id="porte-error" role="alert"><?= e(error_for($errors, 'porte')) ?></p>
        <?php endif; ?>
    </div>

    <div class="signup-grid-2 signup-grid-2--city">
        <div class="signup-field<?= has_error($errors, 'cidade') ? ' signup-field--error' : '' ?>">
            <label class="signup-label" id="cidade-label" for="cidade">Cidade</label>
            <div
                class="signup-dropdown"
                data-dropdown
                data-dropdown-city
                data-signup-select="city"
                data-source-url="<?= e(asset('data/municipios.json')) ?>"
            >
                <div
                    class="signup-control signup-dropdown__control"
                    data-dropdown-toggle
                    role="combobox"
                    tabindex="0"
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    aria-labelledby="cidade-label"
                    aria-describedby="cidade-error"
                    <?= has_error($errors, 'cidade') ? 'aria-invalid="true"' : '' ?>
                >
                    <span class="signup-icon signup-icon--pin" aria-hidden="true"></span>
                    <input
                        id="cidade"
                        class="signup-dropdown__value"
                        type="text"
                        value="<?= e($cidade) ?>"
                        placeholder="São Paulo"
                        readonly
                        tabindex="-1"
                        autocomplete="off"
                    >
                    <span class="signup-icon signup-icon--chevron" aria-hidden="true"></span>
                </div>
                <input type="hidden" name="cidade" value="<?= e($cidade) ?>" data-dropdown-hidden>
                <div class="signup-dropdown__panel signup-dropdown__panel--search" data-dropdown-panel hidden>
                    <div class="signup-dropdown__search-wrap">
                        <input
                            class="signup-dropdown__search"
                            type="text"
                            placeholder="Buscar cidade..."
                            autocomplete="off"
                            data-dropdown-search
                        >
                    </div>
                    <div class="signup-dropdown__list" role="listbox" aria-labelledby="cidade" data-dropdown-list></div>
                </div>
            </div>
            <?php if (has_error($errors, 'cidade')): ?>
                <p class="signup-error" id="cidade-error" role="alert" data-signup-error><?= e(error_for($errors, 'cidade')) ?></p>
            <?php else: ?>
                <p class="signup-error" id="cidade-error" role="alert" data-signup-error hidden>Informe a cidade.</p>
            <?php endif; ?>
        </div>

        <div class="signup-field<?= has_error($errors, 'uf') ? ' signup-field--error' : '' ?>" data-signup-uf>
            <label class="signup-label" for="uf">UF</label>
            <div class="signup-control signup-control--disabled">
                <input
                    id="uf"
                    type="text"
                    value="<?= e($uf) ?>"
                    placeholder="UF"
                    disabled
                    data-uf-display
                    <?= has_error($errors, 'uf') ? 'aria-invalid="true" aria-describedby="uf-error"' : 'aria-describedby="uf-error"' ?>
                >
            </div>
            <input type="hidden" name="uf" value="<?= e($uf) ?>" data-uf-hidden>
            <?php if (has_error($errors, 'uf')): ?>
                <p class="signup-error" id="uf-error" role="alert" data-signup-error><?= e(error_for($errors, 'uf')) ?></p>
            <?php else: ?>
                <p class="signup-error" id="uf-error" role="alert" data-signup-error hidden>Selecione a UF.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="signup-info">
        <span class="signup-icon signup-icon--info" aria-hidden="true"></span>
        <div class="signup-info__body">
            <p class="signup-info__title">Validação automática de CNPJ</p>
            <p class="signup-info__text">Buscamos razão social, endereço e CNAE na Receita.</p>
        </div>
    </div>

    <div class="signup-actions">
        <div class="signup-actions__row">
            <a class="signup-btn signup-btn--ghost" href="<?= e(url('/cadastro/responsavel')) ?>">Voltar</a>
            <button class="signup-btn signup-btn--primary" type="submit" data-submit-once data-label="Continuando">
                Continuar
            </button>
        </div>
        <p class="signup-footer">
            <span>Já tem uma conta?</span>
            <a href="<?= e(url('/login')) ?>">Entrar</a>
        </p>
    </div>
</form>
