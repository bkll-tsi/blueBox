<?php

declare(strict_types=1);

/** @var array<string, string> $errors */
/** @var array<string, mixed> $old */
/** @var string $email */
/** @var string $emailMasked */
/** @var bool $emailSent */
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$email = (string) ($email ?? '');
$emailMasked = (string) ($emailMasked ?? '');
$emailSent = (bool) ($emailSent ?? true);
$hasCodeError = has_error($errors, 'codigo');
$generalError = (string) ($errors['geral'] ?? '');
$displayEmail = $email !== '' ? $email : $emailMasked;
$logMail = strtolower(trim((string) config('mail.driver', 'log'))) === 'log';
$authVariant = 'signup';
?>
<?php require BASE_PATH . '/frontend/components/auth/progress.php'; ?>

<div class="signup-heading">
    <h1 class="signup-title" id="auth-title">Confirme seu e-mail</h1>
    <p class="signup-subtitle signup-email-line">
        <span>Enviamos um código de 6 dígitos para</span>
        <strong><?= e($displayEmail) ?></strong>
    </p>
</div>

<?php if ($generalError !== ''): ?>
    <p class="signup-general-error" role="alert"><?= e($generalError) ?></p>
<?php endif; ?>

<?php if ($logMail): ?>
    <p class="signup-hint">Modo local: o código está em storage/logs/mail.log.</p>
<?php endif; ?>

<?php if (!$emailSent): ?>
    <p class="signup-general-error" role="alert">
        Não foi possível enviar o código. Verifique a configuração de SMTP e use o reenvio abaixo.
    </p>
<?php endif; ?>

<form id="confirm-code-form" class="signup-code-form" method="post" action="<?= e(url('/cadastro/confirmar')) ?>" novalidate>
    <?= csrf_field() ?>

    <fieldset class="signup-code-fieldset">
        <legend class="sr-only">Código de confirmação</legend>
        <div class="signup-code" data-code-group>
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
                    <?= $i === 0 ? 'id="codigo" autocomplete="one-time-code" autofocus' : 'autocomplete="off"' ?>
                    <?= $hasCodeError ? 'aria-invalid="true" aria-describedby="codigo-error"' : '' ?>
                >
            <?php endfor; ?>
        </div>
        <?php if ($hasCodeError): ?>
            <p class="signup-error" id="codigo-error" role="alert"><?= e(error_for($errors, 'codigo')) ?></p>
        <?php endif; ?>
    </fieldset>
</form>

<form class="signup-resend" method="post" action="<?= e(url('/cadastro/reenviar-codigo')) ?>">
    <?= csrf_field() ?>
    <button class="signup-resend__timer" type="submit" data-resend-button data-resend-countdown="60">
        Reenviar código em 01:00
    </button>
    <span class="signup-resend__help">
        <span class="signup-icon signup-icon--info" aria-hidden="true"></span>
        <span>Não recebeu o código?</span>
    </span>
</form>

<div class="signup-actions">
    <div class="signup-actions__row signup-actions__row--single">
        <button class="signup-btn signup-btn--primary signup-btn--block" type="submit" form="confirm-code-form" data-submit-once data-label="Confirmando">
            Confirmar
        </button>
    </div>
</div>
