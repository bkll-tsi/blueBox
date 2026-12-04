<?php

declare(strict_types=1);

/** @var array<string, string> $errors */
/** @var array<string, mixed> $old */
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$firstError = first_error_field($errors);
$generalError = (string) ($errors['geral'] ?? '');
$authVariant = 'signup';
?>
<?php require BASE_PATH . '/frontend/components/auth/progress.php'; ?>

<div class="signup-heading">
    <h1 class="signup-title" id="auth-title">Crie sua conta</h1>
    <p class="signup-subtitle">14 dias grátis, sem cartão de crédito.</p>
</div>

<?php if ($generalError !== ''): ?>
    <p class="signup-general-error" role="alert"><?= e($generalError) ?></p>
<?php endif; ?>

<form class="signup-form" method="post" action="<?= e(url('/cadastro/responsavel')) ?>" novalidate>
    <?= csrf_field() ?>

    <div class="signup-grid-2">
        <div class="signup-field<?= has_error($errors, 'nome') ? ' signup-field--error' : '' ?>">
            <label class="signup-label" for="nome">Nome</label>
            <div class="signup-control">
                <span class="signup-icon signup-icon--user" aria-hidden="true"></span>
                <input
                    id="nome"
                    name="nome"
                    type="text"
                    value="<?= e($old['nome'] ?? '') ?>"
                    placeholder="Chester Charles"
                    maxlength="80"
                    autocomplete="given-name"
                    data-signup-validate="name"
                    <?= $firstError === 'nome' ? 'autofocus' : '' ?>
                    <?= has_error($errors, 'nome') ? 'aria-invalid="true"' : '' ?>
                    aria-describedby="nome-error"
                >
            </div>
            <p class="signup-error" id="nome-error" role="alert" data-signup-error<?= has_error($errors, 'nome') ? '' : ' hidden' ?>><?= e(has_error($errors, 'nome') ? error_for($errors, 'nome') : 'Informe o nome.') ?></p>
        </div>

        <div class="signup-field<?= has_error($errors, 'sobrenome') ? ' signup-field--error' : '' ?>">
            <label class="signup-label" for="sobrenome">Sobrenome</label>
            <div class="signup-control">
                <span class="signup-icon signup-icon--user" aria-hidden="true"></span>
                <input
                    id="sobrenome"
                    name="sobrenome"
                    type="text"
                    value="<?= e($old['sobrenome'] ?? '') ?>"
                    placeholder="Bennington"
                    maxlength="80"
                    autocomplete="family-name"
                    data-signup-validate="surname"
                    <?= $firstError === 'sobrenome' ? 'autofocus' : '' ?>
                    <?= has_error($errors, 'sobrenome') ? 'aria-invalid="true"' : '' ?>
                    aria-describedby="sobrenome-error"
                >
            </div>
            <p class="signup-error" id="sobrenome-error" role="alert" data-signup-error<?= has_error($errors, 'sobrenome') ? '' : ' hidden' ?>><?= e(has_error($errors, 'sobrenome') ? error_for($errors, 'sobrenome') : 'Informe o sobrenome.') ?></p>
        </div>
    </div>

    <div class="signup-grid-2">
        <div class="signup-field<?= has_error($errors, 'email') ? ' signup-field--error' : '' ?>">
            <label class="signup-label" for="email">E-mail corporativo</label>
            <div class="signup-control">
                <span class="signup-icon signup-icon--mail" aria-hidden="true"></span>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="<?= e($old['email'] ?? '') ?>"
                    placeholder="voce@empresa.com.br"
                    maxlength="180"
                    autocomplete="email"
                    inputmode="email"
                    data-signup-validate="email"
                    <?= $firstError === 'email' ? 'autofocus' : '' ?>
                    <?= has_error($errors, 'email') ? 'aria-invalid="true"' : '' ?>
                    aria-describedby="email-error"
                >
            </div>
            <p class="signup-error" id="email-error" role="alert" data-signup-error<?= has_error($errors, 'email') ? '' : ' hidden' ?>><?= e(has_error($errors, 'email') ? error_for($errors, 'email') : 'Informe um e-mail válido.') ?></p>
        </div>

        <div class="signup-field<?= has_error($errors, 'whatsapp') ? ' signup-field--error' : '' ?>">
            <label class="signup-label" for="whatsapp">Contato</label>
            <div class="signup-control">
                <span class="signup-icon signup-icon--chat" aria-hidden="true"></span>
                <input
                    id="whatsapp"
                    name="whatsapp"
                    type="tel"
                    value="<?= e($old['whatsapp'] ?? '') ?>"
                    maxlength="15"
                    autocomplete="tel-national"
                    inputmode="numeric"
                    placeholder="(11) 90000-0000"
                    data-mask="whatsapp"
                    data-signup-validate="phone"
                    <?= $firstError === 'whatsapp' ? 'autofocus' : '' ?>
                    <?= has_error($errors, 'whatsapp') ? 'aria-invalid="true"' : '' ?>
                    aria-describedby="whatsapp-error"
                >
            </div>
            <p class="signup-error" id="whatsapp-error" role="alert" data-signup-error<?= has_error($errors, 'whatsapp') ? '' : ' hidden' ?>><?= e(has_error($errors, 'whatsapp') ? error_for($errors, 'whatsapp') : 'Informe um WhatsApp válido com DDD.') ?></p>
        </div>
    </div>

    <div class="signup-field<?= has_error($errors, 'senha') ? ' signup-field--error' : '' ?>">
        <div class="signup-label-row">
            <label class="signup-label" for="senha">Senha</label>
            <span class="signup-hint">Mínimo 12 caracteres</span>
        </div>
        <div class="signup-control">
            <span class="signup-icon signup-icon--lock" aria-hidden="true"></span>
            <input
                id="senha"
                name="senha"
                type="password"
                value=""
                placeholder="Crie uma senha"
                maxlength="128"
                autocomplete="new-password"
                data-signup-validate="password"
                <?= $firstError === 'senha' ? 'autofocus' : '' ?>
                <?= has_error($errors, 'senha') ? 'aria-invalid="true"' : '' ?>
                aria-describedby="senha-error"
            >
            <button
                class="signup-password-toggle"
                type="button"
                data-password-toggle
                aria-label="Mostrar senha"
                aria-pressed="false"
            >
                <span class="signup-password-eye" aria-hidden="true"></span>
            </button>
        </div>
        <p class="signup-error" id="senha-error" role="alert" data-signup-error<?= has_error($errors, 'senha') ? '' : ' hidden' ?>><?= e(has_error($errors, 'senha') ? error_for($errors, 'senha') : 'Informe a senha.') ?></p>
    </div>

    <div class="signup-field<?= has_error($errors, 'senha_confirmacao') ? ' signup-field--error' : '' ?>">
        <label class="signup-label" for="senha_confirmacao">Confirme a sua senha</label>
        <div class="signup-control">
            <span class="signup-icon signup-icon--lock" aria-hidden="true"></span>
            <input
                id="senha_confirmacao"
                name="senha_confirmacao"
                type="password"
                value=""
                placeholder="Confirme a sua senha"
                maxlength="128"
                autocomplete="new-password"
                data-signup-validate="confirm"
                <?= $firstError === 'senha_confirmacao' ? 'autofocus' : '' ?>
                <?= has_error($errors, 'senha_confirmacao') ? 'aria-invalid="true"' : '' ?>
                aria-describedby="senha_confirmacao-error"
            >
            <button
                class="signup-password-toggle"
                type="button"
                data-password-toggle
                aria-label="Mostrar confirmação de senha"
                aria-pressed="false"
            >
                <span class="signup-password-eye" aria-hidden="true"></span>
            </button>
        </div>
        <p class="signup-error" id="senha_confirmacao-error" role="alert" data-signup-error<?= has_error($errors, 'senha_confirmacao') ? '' : ' hidden' ?>><?= e(has_error($errors, 'senha_confirmacao') ? error_for($errors, 'senha_confirmacao') : 'Confirme a sua senha.') ?></p>
    </div>

    <div class="signup-field">
        <label class="signup-terms<?= has_error($errors, 'termos') ? ' signup-terms--error' : '' ?>">
            <input
                type="checkbox"
                id="termos"
                name="termos"
                value="1"
                <?= !empty($old['termos']) ? 'checked' : '' ?>
                <?= has_error($errors, 'termos') ? 'aria-invalid="true" aria-describedby="termos-error"' : '' ?>
            >
            <span class="signup-check" aria-hidden="true"></span>
            <span>Li e aceito os <a href="#" data-signup-terms-link>Termos de uso</a> e a <a href="#" data-signup-terms-link>Política de privacidade</a></span>
        </label>
        <?php if (has_error($errors, 'termos')): ?>
            <p class="signup-error" id="termos-error" role="alert"><?= e(error_for($errors, 'termos')) ?></p>
        <?php endif; ?>
    </div>

    <div class="signup-actions">
        <div class="signup-actions__row">
            <a class="signup-btn signup-btn--ghost" href="<?= e(url('/login')) ?>">Voltar</a>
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
