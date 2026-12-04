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
$hasFormError = $errors !== [];

// Ativa o layout visual exclusivo da tela de login.
$authVariant = 'login';
?>
<div class="login-card">
    <header class="login-header">
        <div class="login-brand">
            <img
                class="login-brand__symbol"
                src="<?= e(asset('images/mascote/logo.png')) ?>"
                alt=""
                width="48"
                height="48"
            >
            <span class="login-brand__wordmark" aria-hidden="true">
                <span>BLUE</span>
                <span>BOX</span>
            </span>
        </div>
        <h1 class="login-title" id="auth-title">Iniciar sessão</h1>
    </header>

    <div class="login-body">
        <form class="login-form" method="post" action="<?= e(url('/login')) ?>" novalidate>
            <?= csrf_field() ?>
            <?php if ($redirectTo !== null): ?>
                <input type="hidden" name="redirect_to" value="<?= e($redirectTo) ?>">
            <?php endif; ?>

            <div class="login-fields">
                <div class="login-field<?= $hasFormError ? ' login-field--error' : '' ?>">
                    <label class="sr-only" for="email">E-mail</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="<?= e($email) ?>"
                        placeholder="Insira seu endereço de email"
                        maxlength="180"
                        autocomplete="email"
                        inputmode="email"
                        <?= $firstError === 'email' || ($firstError === null && $generalError !== '') ? 'autofocus' : '' ?>
                        <?= has_error($errors, 'email') ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>
                    >
                    <?php if (has_error($errors, 'email')): ?>
                        <p class="login-field__error" id="email-error" role="alert"><?= e(error_for($errors, 'email')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="login-field<?= $hasFormError ? ' login-field--error' : '' ?>">
                    <label class="sr-only" for="senha">Senha</label>
                    <div class="login-field__control">
                        <input
                            id="senha"
                            name="senha"
                            type="password"
                            value=""
                            placeholder="Sua senha"
                            maxlength="128"
                            autocomplete="current-password"
                            <?= $firstError === 'senha' ? 'autofocus' : '' ?>
                            <?= has_error($errors, 'senha')
                                ? 'aria-invalid="true" aria-describedby="senha-error"'
                                : ($generalError !== '' ? 'aria-describedby="geral-error"' : '') ?>
                        >
                        <button
                            class="login-field__toggle"
                            type="button"
                            data-password-toggle
                            aria-label="Mostrar senha"
                            aria-pressed="false"
                        >
                            <span class="login-field__eye" aria-hidden="true"></span>
                        </button>
                    </div>
                    <?php if (has_error($errors, 'senha')): ?>
                        <p class="login-field__error" id="senha-error" role="alert"><?= e(error_for($errors, 'senha')) ?></p>
                    <?php elseif ($generalError !== ''): ?>
                        <p class="login-field__error" id="geral-error" role="alert" tabindex="-1">
                            <?= e($generalError) ?>
                            <?php if ($emailPending): ?>
                                <a href="<?= e(url('/cadastro/confirmar')) ?>">Abrir a confirmação de e-mail</a>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="login-meta">
                <label class="login-remember">
                    <input type="checkbox" name="remember" value="1"<?= $rememberChecked ? ' checked' : '' ?>>
                    <span class="login-remember__box" aria-hidden="true"></span>
                    <span>Lembrar de mim</span>
                </label>
                <a class="login-forgot" href="<?= e(url('/recuperar-senha')) ?>">Esqueceu sua senha?</a>
            </div>

            <button class="login-submit" type="submit" data-submit-once data-label="Entrando">
                Entrar
            </button>
        </form>

        <div class="login-divider">
            <p class="login-divider__label">Ou inicie a sessão com</p>
            <button class="login-google" type="button" disabled aria-disabled="true" aria-label="Entrar com Google">
                <span class="login-google__glyph" aria-hidden="true"></span>
            </button>
        </div>

        <footer class="login-footer">
            <div class="login-security">
                <img
                    class="login-security__icon"
                    src="<?= e(asset('icons/shield.svg')) ?>"
                    alt=""
                    width="12"
                    height="12"
                >
                <span>Conexão segura · Dados protegidos pela LGPD</span>
            </div>
            <p class="login-signup">
                <span>Ainda não tem conta?</span>
                <a href="<?= e(url('/cadastro/responsavel')) ?>">Criar conta grátis</a>
            </p>
        </footer>
    </div>

    <img
        class="login-mascot"
        src="<?= e(asset('images/mascote/mascoteLoginPage.png')) ?>"
        alt=""
        width="295"
        height="295"
    >
</div>
