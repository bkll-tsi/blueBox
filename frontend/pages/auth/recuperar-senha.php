<?php

declare(strict_types=1);

/** @var array<string, string> $errors */
/** @var array<string, mixed> $old */
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$firstError = first_error_field(array_diff_key($errors, ['geral' => true]));
$generalError = (string) ($errors['geral'] ?? '');
$email = (string) ($old['email'] ?? '');
?>
<div class="login-card" style="max-width: 440px; margin: 0 auto;">
    <h1 class="auth-title" id="auth-title">Recuperar senha</h1>
    <p class="auth-subtitle">
        Informe o e-mail da sua conta. Se ele existir, enviaremos um código de 6 dígitos
        válido por 10 minutos.
    </p>

    <?php if ($generalError !== ''): ?>
        <div class="alert alert--error" role="alert" tabindex="-1">
            <span><?= e($generalError) ?></span>
        </div>
    <?php endif; ?>

    <form class="auth-form" method="post" action="<?= e(url('/recuperar-senha')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field<?= has_error($errors, 'email') ? ' field--error' : '' ?>">
            <label for="email">E-mail</label>
            <input
                id="email"
                name="email"
                type="email"
                value="<?= e($email) ?>"
                maxlength="180"
                autocomplete="email"
                inputmode="email"
                <?= $firstError === 'email' || ($firstError === null && $generalError !== '') ? 'autofocus' : '' ?>
                <?= has_error($errors, 'email') ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>
            >
            <?php if (has_error($errors, 'email')): ?>
                <p class="field__error" id="email-error" role="alert"><?= e(error_for($errors, 'email')) ?></p>
            <?php endif; ?>
        </div>

        <button class="btn btn--primary btn--block" type="submit" data-submit-once data-label="Enviando código">
            Enviar código
        </button>
    </form>

    <p class="auth-back"><a href="<?= e(url('/login')) ?>">← Voltar para o login</a></p>
</div>
