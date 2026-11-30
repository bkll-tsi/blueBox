<?php

declare(strict_types=1);

/** @var array<string, string> $errors */
/** @var array<string, mixed> $old */
/** @var string $emailMasked */
/** @var bool $emailSent */
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$emailMasked = (string) ($emailMasked ?? '');
$emailSent = (bool) ($emailSent ?? true);
$hasCodeError = has_error($errors, 'codigo');
$logMail = strtolower(trim((string) config('mail.driver', 'log'))) === 'log';
?>
<?php require BASE_PATH . '/frontend/components/auth/progress.php'; ?>

<h1 class="auth-title" id="auth-title">Confirme seu e-mail</h1>
<p class="auth-subtitle">
    <?php if (!$emailSent): ?>
        Não foi possível enviar o código para <strong><?= e($emailMasked) ?></strong>.
        Verifique a configuração de SMTP e use o botão <strong>Reenviar código</strong>.
    <?php elseif ($logMail): ?>
        Seu código de 6 dígitos foi gerado para <strong><?= e($emailMasked) ?></strong>.
        No modo local, ele fica em <code>storage/logs/mail.log</code>.
    <?php else: ?>
        Enviamos um código de 6 dígitos para <strong><?= e($emailMasked) ?></strong>.
    <?php endif; ?>
    Ele vale por 30 minutos e só pode ser usado uma vez.
</p>

<form class="auth-form" method="post" action="<?= e(url('/cadastro/confirmar')) ?>" novalidate data-signup-form>
    <?= csrf_field() ?>

    <fieldset class="code-fieldset">
        <legend class="code-legend">Código de confirmação</legend>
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
                    <?= $i === 0 ? 'id="codigo" autocomplete="one-time-code" autofocus' : 'autocomplete="off"' ?>
                    <?= $hasCodeError ? 'aria-invalid="true" aria-describedby="codigo-error"' : '' ?>
                >
            <?php endfor; ?>
        </div>
        <?php if ($hasCodeError): ?>
            <p class="field__error" id="codigo-error" role="alert"><?= e(error_for($errors, 'codigo')) ?></p>
        <?php endif; ?>
    </fieldset>

    <button class="btn btn--primary btn--block" type="submit" data-submit-once data-label="Confirmar e-mail">
        Confirmar e-mail
    </button>
</form>

<form class="resend-form" method="post" action="<?= e(url('/cadastro/reenviar-codigo')) ?>">
    <?= csrf_field() ?>
    <p>Não recebeu o código?</p>
    <button class="btn btn--ghost" type="submit" data-submit-once data-label="Reenviar código">
        Reenviar código
    </button>
</form>

<p class="auth-back"><a href="<?= e(url('/cadastro/empresa')) ?>">← Voltar aos dados da empresa</a></p>
