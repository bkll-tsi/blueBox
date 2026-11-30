<?php

declare(strict_types=1);

use App\Support\Enums;

/** @var array<string, string> $errors */
/** @var array<string, mixed> $old */
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$firstError = first_error_field($errors);
$porte = (string) ($old['porte'] ?? '');
$ramo = (string) ($old['ramo_atividade'] ?? 'servicos');
$uf = (string) ($old['uf'] ?? '');
?>
<?php require BASE_PATH . '/frontend/components/auth/progress.php'; ?>

<h1 class="auth-title" id="auth-title">Dados da empresa</h1>
<p class="auth-subtitle">Essas informações definem o plano e o limite de colaboradores da conta.</p>

<form class="auth-form" method="post" action="<?= e(url('/cadastro/empresa')) ?>" novalidate data-signup-form>
    <?= csrf_field() ?>

    <div class="field<?= has_error($errors, 'nome_empresa') ? ' field--error' : '' ?>">
        <label for="nome_empresa">Nome da empresa</label>
        <input
            id="nome_empresa"
            name="nome_empresa"
            type="text"
            value="<?= e($old['nome_empresa'] ?? '') ?>"
            maxlength="160"
            autocomplete="organization"
            <?= $firstError === 'nome_empresa' ? 'autofocus' : '' ?>
            <?= has_error($errors, 'nome_empresa') ? 'aria-invalid="true" aria-describedby="nome_empresa-error"' : '' ?>
        >
        <?php if (has_error($errors, 'nome_empresa')): ?>
            <p class="field__error" id="nome_empresa-error" role="alert"><?= e(error_for($errors, 'nome_empresa')) ?></p>
        <?php endif; ?>
    </div>

    <div class="field<?= has_error($errors, 'cnpj') ? ' field--error' : '' ?>">
        <label for="cnpj">CNPJ</label>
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
            <?= $firstError === 'cnpj' ? 'autofocus' : '' ?>
            <?= has_error($errors, 'cnpj') ? 'aria-invalid="true" aria-describedby="cnpj-error cnpj-help"' : 'aria-describedby="cnpj-help"' ?>
        >
        <p class="field__help" id="cnpj-help">Validamos o formato e os dígitos verificadores. O CNPJ é salvo sem máscara.</p>
        <?php if (has_error($errors, 'cnpj')): ?>
            <p class="field__error" id="cnpj-error" role="alert"><?= e(error_for($errors, 'cnpj')) ?></p>
        <?php endif; ?>
    </div>

    <div class="field<?= has_error($errors, 'segmento') ? ' field--error' : '' ?>">
        <label for="segmento">Segmento</label>
        <input
            id="segmento"
            name="segmento"
            type="text"
            value="<?= e($old['segmento'] ?? '') ?>"
            maxlength="80"
            placeholder="Ex.: Design gráfico"
            <?= $firstError === 'segmento' ? 'autofocus' : '' ?>
            <?= has_error($errors, 'segmento') ? 'aria-invalid="true" aria-describedby="segmento-error"' : '' ?>
        >
        <?php if (has_error($errors, 'segmento')): ?>
            <p class="field__error" id="segmento-error" role="alert"><?= e(error_for($errors, 'segmento')) ?></p>
        <?php endif; ?>
    </div>

    <div class="form-grid">
        <div class="field<?= has_error($errors, 'porte') ? ' field--error' : '' ?>">
            <label for="porte">Porte</label>
            <select
                id="porte"
                name="porte"
                <?= $firstError === 'porte' ? 'autofocus' : '' ?>
                <?= has_error($errors, 'porte') ? 'aria-invalid="true" aria-describedby="porte-error"' : '' ?>
            >
                <option value="">Selecione</option>
                <?php foreach (Enums::portes() as $item): ?>
                    <option value="<?= e($item) ?>" <?= $porte === $item ? 'selected' : '' ?>><?= e($item) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (has_error($errors, 'porte')): ?>
                <p class="field__error" id="porte-error" role="alert"><?= e(error_for($errors, 'porte')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field<?= has_error($errors, 'ramo_atividade') ? ' field--error' : '' ?>">
            <label for="ramo_atividade">Ramo de atividade</label>
            <select
                id="ramo_atividade"
                name="ramo_atividade"
                <?= $firstError === 'ramo_atividade' ? 'autofocus' : '' ?>
                <?= has_error($errors, 'ramo_atividade') ? 'aria-invalid="true" aria-describedby="ramo_atividade-error"' : '' ?>
            >
                <option value="servicos" <?= $ramo === 'servicos' ? 'selected' : '' ?>>Serviços</option>
                <option value="industria" <?= $ramo === 'industria' ? 'selected' : '' ?>>Indústria</option>
            </select>
            <?php if (has_error($errors, 'ramo_atividade')): ?>
                <p class="field__error" id="ramo_atividade-error" role="alert"><?= e(error_for($errors, 'ramo_atividade')) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-grid form-grid--city">
        <div class="field<?= has_error($errors, 'cidade') ? ' field--error' : '' ?>">
            <label for="cidade">Cidade</label>
            <input
                id="cidade"
                name="cidade"
                type="text"
                value="<?= e($old['cidade'] ?? '') ?>"
                maxlength="120"
                autocomplete="address-level2"
                <?= $firstError === 'cidade' ? 'autofocus' : '' ?>
                <?= has_error($errors, 'cidade') ? 'aria-invalid="true" aria-describedby="cidade-error"' : '' ?>
            >
            <?php if (has_error($errors, 'cidade')): ?>
                <p class="field__error" id="cidade-error" role="alert"><?= e(error_for($errors, 'cidade')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field<?= has_error($errors, 'uf') ? ' field--error' : '' ?>">
            <label for="uf">UF</label>
            <select
                id="uf"
                name="uf"
                <?= $firstError === 'uf' ? 'autofocus' : '' ?>
                <?= has_error($errors, 'uf') ? 'aria-invalid="true" aria-describedby="uf-error"' : '' ?>
            >
                <option value="">UF</option>
                <?php foreach (Enums::ufs() as $item): ?>
                    <option value="<?= e($item) ?>" <?= $uf === $item ? 'selected' : '' ?>><?= e($item) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (has_error($errors, 'uf')): ?>
                <p class="field__error" id="uf-error" role="alert"><?= e(error_for($errors, 'uf')) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <button class="btn btn--primary btn--block" type="submit" data-submit-once data-label="Continuar">
        Continuar
    </button>
</form>

<p class="auth-back"><a href="<?= e(url('/cadastro/responsavel')) ?>">← Voltar aos dados do responsável</a></p>
