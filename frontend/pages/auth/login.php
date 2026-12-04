<?php

declare(strict_types=1);

/** @var array<string, string> $errors */
/** @var array<string, mixed> $old */
/** @var string|null $redirectTo */
/** @var bool $emailPending */
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$redirectTo = is_string($redirectTo ?? null) ? $redirectTo : null;
$emailPending = (bool) ($emailPending ?? false);
$firstError = first_error_field(array_diff_key($errors, ['geral' => true]));
$generalError = (string) ($errors['geral'] ?? '');
$email = (string) ($old['email'] ?? '');
$rememberChecked = !empty($old['remember']);
?>
<div class="login-card" style="max-width: 420px; margin: 0 auto;">
    <h1 class="auth-title" id="auth-title">Iniciar sessão</h1>
    <p class="auth-subtitle">Acesse o painel da sua empresa com e-mail e senha.</p>

    <?php if ($generalError !== ''): ?>
        <div class="alert alert--error" role="alert" tabindex="-1">
            <span><?= e($generalError) ?></span>
            <?php if ($emailPending): ?>
                <p style="margin: 8px 0 0;">
                    <a href="<?= e(url('/cadastro/confirmar')) ?>">Abrir a confirmação de e-mail</a>
                </p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form class="auth-form" method="post" action="<?= e(url('/login')) ?>" novalidate>
        <?= csrf_field() ?>
        <?php if ($redirectTo !== null): ?>
            <input type="hidden" name="redirect_to" value="<?= e($redirectTo) ?>">
        <?php endif; ?>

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

        <div class="field<?= has_error($errors, 'senha') ? ' field--error' : '' ?>">
            <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 12px;">
                <label for="senha">Senha</label>
                <a href="<?= e(url('/recuperar-senha')) ?>" style="font-size: 12px; font-weight: 500;">Esqueci minha senha</a>
            </div>
            <input
                id="senha"
                name="senha"
                type="password"
                value=""
                maxlength="128"
                autocomplete="current-password"
                <?= $firstError === 'senha' ? 'autofocus' : '' ?>
                <?= has_error($errors, 'senha') ? 'aria-invalid="true" aria-describedby="senha-error"' : '' ?>
            >
            <?php if (has_error($errors, 'senha')): ?>
                <p class="field__error" id="senha-error" role="alert"><?= e(error_for($errors, 'senha')) ?></p>
            <?php endif; ?>
        </div>

        <label class="check">
            <input type="checkbox" name="remember" value="1"<?= $rememberChecked ? ' checked' : '' ?>>
            <span>Lembrar de mim</span>
        </label>

        <button class="btn btn--primary btn--block" type="submit" data-submit-once data-label="Entrando">
            Entrar
        </button>
    </form>

    <p class="auth-switch">Ainda não tem uma conta? <a href="<?= e(url('/cadastro/responsavel')) ?>">Criar conta</a></p>
</div>
