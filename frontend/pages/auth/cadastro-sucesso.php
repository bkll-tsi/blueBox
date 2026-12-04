<?php

declare(strict_types=1);

/** @var string $email */
/** @var string $empresaNome */
/** @var string $empresaPorte */
/** @var int $trialDays */
$email = (string) ($email ?? '');
$empresaNome = trim((string) ($empresaNome ?? ''));
$empresaPorte = trim((string) ($empresaPorte ?? ''));
$trialDays = (int) ($trialDays ?? 14);
$empresa = trim($empresaNome . ($empresaPorte !== '' ? ' · ' . $empresaPorte : ''));
$authVariant = 'signup';
?>
<div class="signup-success">
    <span class="signup-success__icon" aria-hidden="true">
        <span class="signup-success__check"></span>
    </span>

    <div class="signup-success__heading">
        <h1 class="signup-success__title" id="auth-title">Conta criada!</h1>
        <p class="signup-success__subtitle">Seu teste de <?= $trialDays ?> dias começou. Sem cartão de crédito.</p>
    </div>

    <div class="signup-success__details">
        <div class="signup-success__detail signup-success__detail--bordered">
            <span class="signup-success__label">Empresa</span>
            <span class="signup-success__value"><?= e($empresa !== '' ? $empresa : 'Sua empresa') ?></span>
        </div>
        <div class="signup-success__detail">
            <span class="signup-success__label">Acesso</span>
            <span class="signup-success__value"><?= e($email) ?></span>
        </div>
    </div>

    <div class="signup-success__actions">
        <a class="signup-success__cta" href="<?= e(url('/painel')) ?>">Continuar para área administrativa</a>
        <p class="signup-success__note">Você pode convidar seu time ao acessar o sistema</p>
    </div>
</div>
