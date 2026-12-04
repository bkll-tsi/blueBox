<?php

declare(strict_types=1);

/** @var array<string, string> $errors */
/** @var array<string, mixed> $old */
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$firstError = first_error_field(array_diff_key($errors, ['geral' => true]));
$generalError = (string) ($errors['geral'] ?? '');
$email = (string) ($old['email'] ?? '');
$emailError = has_error($errors, 'email');
$authVariant = 'password';
?>
<div class="recovery-card recovery-card--request">
    <div class="recovery-content">
        <a class="recovery-back" href="<?= e(url('/login')) ?>">
            <span class="recovery-icon recovery-icon--arrow" aria-hidden="true"></span>
            <span>Voltar ao login</span>
        </a>

        <div class="recovery-body">
            <div class="recovery-heading">
                <h1 class="recovery-title" id="auth-title">Esqueceu a senha?</h1>
                <p class="recovery-subtitle">
                    Informe o e-mail da sua conta e enviaremos um código de verificação.
                </p>
            </div>

            <?php if ($generalError !== ''): ?>
                <p class="recovery-error recovery-error--general" role="alert"><?= e($generalError) ?></p>
            <?php endif; ?>

            <form class="recovery-form" method="post" action="<?= e(url('/recuperar-senha')) ?>" novalidate>
                <?= csrf_field() ?>

                <div class="recovery-field<?= $emailError ? ' recovery-field--error' : '' ?>">
                    <label class="recovery-label" for="email">E-mail</label>
                    <div class="recovery-control">
                        <span class="recovery-icon recovery-icon--mail" aria-hidden="true"></span>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="<?= e($email) ?>"
                            placeholder="voce@empresa.com.br"
                            maxlength="180"
                            autocomplete="email"
                            inputmode="email"
                            <?= $firstError === 'email' || ($firstError === null && $generalError !== '') ? 'autofocus' : '' ?>
                            <?= $emailError ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>
                        >
                    </div>
                    <?php if ($emailError): ?>
                        <p class="recovery-error" id="email-error" role="alert"><?= e(error_for($errors, 'email')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="recovery-submit-block">
                    <p class="recovery-expiry">
                        <span class="recovery-icon recovery-icon--clock" aria-hidden="true"></span>
                        <span>O código expira em 10 minutos.</span>
                    </p>
                    <button class="recovery-button" type="submit" data-submit-once data-label="Enviando código">
                        Enviar código
                    </button>
                </div>
            </form>
        </div>

        <p class="recovery-support">
            Não lembra o e-mail cadastrado?
            <a href="mailto:naoresponda.bluebox@gmail.com">Fale com o suporte</a>
        </p>
    </div>
</div>
