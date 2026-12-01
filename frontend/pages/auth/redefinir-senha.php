<?php

declare(strict_types=1);

/** @var string $stage */
/** @var string $emailMasked */
/** @var array<string, string> $errors */
$stage = ($stage ?? 'codigo') === 'senha' ? 'senha' : 'codigo';
$emailMasked = (string) ($emailMasked ?? '');
$errors = is_array($errors ?? null) ? $errors : [];
$firstError = first_error_field(array_diff_key($errors, ['geral' => true]));
$generalError = (string) ($errors['geral'] ?? '');
$hasCodeError = has_error($errors, 'codigo');
?>
<div class="login-card" style="max-width: 440px; margin: 0 auto;">
    <?php if ($stage === 'codigo'): ?>
        <h1 class="auth-title" id="auth-title">Informe o código</h1>
        <p class="auth-subtitle">
            <?php if ($emailMasked !== ''): ?>
                Enviamos um código de 6 dígitos para <strong><?= e($emailMasked) ?></strong>.
            <?php else: ?>
                Informe o código de 6 dígitos enviado ao seu e-mail.
            <?php endif; ?>
            Ele expira em 10 minutos e só pode ser usado uma vez.
        </p>

        <?php if ($generalError !== ''): ?>
            <div class="alert alert--error" role="alert" tabindex="-1">
                <span><?= e($generalError) ?></span>
            </div>
        <?php endif; ?>

        <form class="auth-form" method="post" action="<?= e(url('/redefinir-senha/validar')) ?>" novalidate>
            <?= csrf_field() ?>

            <fieldset class="code-fieldset">
                <legend class="code-legend">Código de recuperação</legend>
                <div class="code-inputs" data-code-group>
                    <?php for ($i = 0; $i < 6; $i++): ?>
                        <input
                            class="code-input"
                            type="text"
                            name="codigo[]"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            maxlength="1"
                            value=""
                            aria-label="Dígito <?= $i + 1 ?> de 6"
                            autocomplete="<?= $i === 0 ? 'one-time-code' : 'off' ?>"
                            <?= $i === 0 ? 'id="codigo" autofocus' : '' ?>
                            <?= $hasCodeError ? 'aria-invalid="true" aria-describedby="codigo-error"' : '' ?>
                        >
                    <?php endfor; ?>
                </div>
                <?php if ($hasCodeError): ?>
                    <p class="field__error" id="codigo-error" role="alert"><?= e(error_for($errors, 'codigo')) ?></p>
                <?php endif; ?>
            </fieldset>

            <button class="btn btn--primary btn--block" type="submit" data-submit-once data-label="Validar código">
                Validar código
            </button>
        </form>

        <form class="resend-form" method="post" action="<?= e(url('/redefinir-senha/reenviar')) ?>">
            <?= csrf_field() ?>
            <p>Não recebeu o código?</p>
            <button class="btn btn--ghost" type="submit" data-submit-once data-label="Reenviando">
                Reenviar
            </button>
        </form>
    <?php else: ?>
        <h1 class="auth-title" id="auth-title">Crie uma nova senha</h1>
        <p class="auth-subtitle">
            <?php if ($emailMasked !== ''): ?>
                Defina a nova senha da conta <strong><?= e($emailMasked) ?></strong>.
            <?php else: ?>
                Defina a nova senha da sua conta.
            <?php endif; ?>
            Ao salvar, as sessões antigas serão encerradas.
        </p>

        <?php if ($generalError !== ''): ?>
            <div class="alert alert--error" role="alert" tabindex="-1">
                <span><?= e($generalError) ?></span>
            </div>
        <?php endif; ?>

        <form class="auth-form" method="post" action="<?= e(url('/redefinir-senha')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="field<?= has_error($errors, 'nova_senha') ? ' field--error' : '' ?>">
                <label for="nova_senha">Nova senha</label>
                <input
                    id="nova_senha"
                    name="nova_senha"
                    type="password"
                    value=""
                    maxlength="128"
                    autocomplete="new-password"
                    data-password-input
                    <?= $firstError === 'nova_senha' ? 'autofocus' : '' ?>
                    <?= has_error($errors, 'nova_senha') ? 'aria-invalid="true" aria-describedby="nova_senha-error senha-help"' : 'aria-describedby="senha-help"' ?>
                >
                <?php if (has_error($errors, 'nova_senha')): ?>
                    <p class="field__error" id="nova_senha-error" role="alert"><?= e(error_for($errors, 'nova_senha')) ?></p>
                <?php endif; ?>
            </div>

            <div class="field<?= has_error($errors, 'nova_senha_confirmacao') ? ' field--error' : '' ?>">
                <label for="nova_senha_confirmacao">Confirme a nova senha</label>
                <input
                    id="nova_senha_confirmacao"
                    name="nova_senha_confirmacao"
                    type="password"
                    value=""
                    maxlength="128"
                    autocomplete="new-password"
                    <?= $firstError === 'nova_senha_confirmacao' ? 'autofocus' : '' ?>
                    <?= has_error($errors, 'nova_senha_confirmacao') ? 'aria-invalid="true" aria-describedby="nova_senha_confirmacao-error"' : '' ?>
                >
                <?php if (has_error($errors, 'nova_senha_confirmacao')): ?>
                    <p class="field__error" id="nova_senha_confirmacao-error" role="alert"><?= e(error_for($errors, 'nova_senha_confirmacao')) ?></p>
                <?php endif; ?>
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

            <button class="btn btn--primary btn--block" type="submit" data-submit-once data-label="Salvar nova senha">
                Salvar nova senha
            </button>
        </form>

        <p class="auth-back"><a href="<?= e(url('/login')) ?>">← Voltar para o login</a></p>
    <?php endif; ?>
</div>
