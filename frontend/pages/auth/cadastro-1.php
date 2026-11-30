<?php

declare(strict_types=1);

/** @var array<string, string> $errors */
/** @var array<string, mixed> $old */
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$firstError = first_error_field($errors);
?>
<?php require BASE_PATH . '/frontend/components/auth/progress.php'; ?>

<h1 class="auth-title" id="auth-title">Crie sua conta</h1>
<p class="auth-subtitle">Comece seu teste de 14 dias. Sem cartão de crédito.</p>

<form class="auth-form" method="post" action="<?= e(url('/cadastro/responsavel')) ?>" novalidate data-signup-form>
    <?= csrf_field() ?>

    <div class="form-grid">
        <div class="field<?= has_error($errors, 'nome') ? ' field--error' : '' ?>">
            <label for="nome">Nome</label>
            <input
                id="nome"
                name="nome"
                type="text"
                value="<?= e($old['nome'] ?? '') ?>"
                maxlength="80"
                autocomplete="given-name"
                <?= $firstError === 'nome' ? 'autofocus' : '' ?>
                <?= has_error($errors, 'nome') ? 'aria-invalid="true" aria-describedby="nome-error"' : '' ?>
            >
            <?php if (has_error($errors, 'nome')): ?>
                <p class="field__error" id="nome-error" role="alert"><?= e(error_for($errors, 'nome')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field<?= has_error($errors, 'sobrenome') ? ' field--error' : '' ?>">
            <label for="sobrenome">Sobrenome</label>
            <input
                id="sobrenome"
                name="sobrenome"
                type="text"
                value="<?= e($old['sobrenome'] ?? '') ?>"
                maxlength="80"
                autocomplete="family-name"
                <?= $firstError === 'sobrenome' ? 'autofocus' : '' ?>
                <?= has_error($errors, 'sobrenome') ? 'aria-invalid="true" aria-describedby="sobrenome-error"' : '' ?>
            >
            <?php if (has_error($errors, 'sobrenome')): ?>
                <p class="field__error" id="sobrenome-error" role="alert"><?= e(error_for($errors, 'sobrenome')) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="field<?= has_error($errors, 'email') ? ' field--error' : '' ?>">
        <label for="email">E-mail corporativo</label>
        <input
            id="email"
            name="email"
            type="email"
            value="<?= e($old['email'] ?? '') ?>"
            maxlength="180"
            autocomplete="email"
            inputmode="email"
            <?= $firstError === 'email' ? 'autofocus' : '' ?>
            <?= has_error($errors, 'email') ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>
        >
        <?php if (has_error($errors, 'email')): ?>
            <p class="field__error" id="email-error" role="alert"><?= e(error_for($errors, 'email')) ?></p>
        <?php endif; ?>
    </div>

    <div class="field<?= has_error($errors, 'whatsapp') ? ' field--error' : '' ?>">
        <label for="whatsapp">WhatsApp</label>
        <input
            id="whatsapp"
            name="whatsapp"
            type="tel"
            value="<?= e($old['whatsapp'] ?? '') ?>"
            maxlength="15"
            autocomplete="tel-national"
            inputmode="numeric"
            placeholder="(11) 99999-9999"
            data-mask="whatsapp"
            <?= $firstError === 'whatsapp' ? 'autofocus' : '' ?>
            <?= has_error($errors, 'whatsapp') ? 'aria-invalid="true" aria-describedby="whatsapp-error whatsapp-help"' : 'aria-describedby="whatsapp-help"' ?>
        >
        <p class="field__help" id="whatsapp-help">Informe DDD + número. A máscara é apenas visual.</p>
        <?php if (has_error($errors, 'whatsapp')): ?>
            <p class="field__error" id="whatsapp-error" role="alert"><?= e(error_for($errors, 'whatsapp')) ?></p>
        <?php endif; ?>
    </div>

    <div class="form-grid">
        <div class="field<?= has_error($errors, 'senha') ? ' field--error' : '' ?>">
            <label for="senha">Senha</label>
            <input
                id="senha"
                name="senha"
                type="password"
                value=""
                maxlength="128"
                autocomplete="new-password"
                data-password-input
                <?= $firstError === 'senha' ? 'autofocus' : '' ?>
                <?= has_error($errors, 'senha') ? 'aria-invalid="true" aria-describedby="senha-error senha-help"' : 'aria-describedby="senha-help"' ?>
            >
            <?php if (has_error($errors, 'senha')): ?>
                <p class="field__error" id="senha-error" role="alert"><?= e(error_for($errors, 'senha')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field<?= has_error($errors, 'senha_confirmacao') ? ' field--error' : '' ?>">
            <label for="senha_confirmacao">Confirme a senha</label>
            <input
                id="senha_confirmacao"
                name="senha_confirmacao"
                type="password"
                value=""
                maxlength="128"
                autocomplete="new-password"
                <?= $firstError === 'senha_confirmacao' ? 'autofocus' : '' ?>
                <?= has_error($errors, 'senha_confirmacao') ? 'aria-invalid="true" aria-describedby="senha_confirmacao-error"' : '' ?>
            >
            <?php if (has_error($errors, 'senha_confirmacao')): ?>
                <p class="field__error" id="senha_confirmacao-error" role="alert"><?= e(error_for($errors, 'senha_confirmacao')) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="password-help" id="senha-help">
        <p class="password-help__title">A senha deve conter:</p>
        <ul class="password-checklist" data-password-checklist>
            <li data-rule="length"><span aria-hidden="true">○</span> 12 a 128 caracteres</li>
            <li data-rule="upper"><span aria-hidden="true">○</span> Uma letra maiúscula</li>
            <li data-rule="lower"><span aria-hidden="true">○</span> Uma letra minúscula</li>
            <li data-rule="number"><span aria-hidden="true">○</span> Um número</li>
            <li data-rule="special"><span aria-hidden="true">○</span> Um caractere especial</li>
            <li data-rule="forbidden"><span aria-hidden="true">○</span> Sem os caracteres &quot; &#39; \ &lt; &gt;</li>
        </ul>
    </div>

    <div class="field field--check<?= has_error($errors, 'termos') ? ' field--error' : '' ?>">
        <label class="check">
            <input
                type="checkbox"
                id="termos"
                name="termos"
                value="1"
                <?= !empty($old['termos']) ? 'checked' : '' ?>
                <?= has_error($errors, 'termos') ? 'aria-invalid="true" aria-describedby="termos-error"' : '' ?>
            >
            <span>Li e aceito os termos de uso e a política de privacidade.</span>
        </label>
        <?php if (has_error($errors, 'termos')): ?>
            <p class="field__error" id="termos-error" role="alert"><?= e(error_for($errors, 'termos')) ?></p>
        <?php endif; ?>
    </div>

    <button class="btn btn--primary btn--block" type="submit" data-submit-once data-label="Criar conta e continuar">
        Criar conta e continuar
    </button>
</form>

<p class="auth-switch">Já tem uma conta? <a href="<?= e(url('/login')) ?>">Entrar</a></p>
