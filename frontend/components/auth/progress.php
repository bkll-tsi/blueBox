<?php

declare(strict_types=1);

/** @var int $step */
/** @var array<string, string> $errors */
/** @var array<string, mixed> $old */
$step = (int) ($step ?? 1);
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$firstError = first_error_field($errors);
?>
<div class="auth-progress">
    <div class="auth-progress__labels">
        <span<?= $step === 1 ? ' aria-current="step"' : '' ?>>Responsável</span>
        <span<?= $step === 2 ? ' aria-current="step"' : '' ?>>Empresa</span>
        <span<?= $step === 3 ? ' aria-current="step"' : '' ?>>Confirmação</span>
    </div>
    <div class="auth-progress__track" role="progressbar" aria-valuemin="1" aria-valuemax="3" aria-valuenow="<?= $step ?>" aria-label="Etapa <?= $step ?> de 3">
        <span style="width: <?= (int) round(($step / 3) * 100) ?>%"></span>
    </div>
    <p class="auth-step">Etapa <?= $step ?> de 3</p>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert--error" role="alert" tabindex="-1" data-error-summary>
        <strong>Verifique os campos destacados.</strong>
        <ul class="alert__list">
            <?php foreach ($errors as $field => $message): ?>
                <li><a href="#<?= e((string) $field) ?>"><?= e($message) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
