<?php

declare(strict_types=1);

/** @var string $email */
/** @var int $trialDays */
$email = (string) ($email ?? '');
$trialDays = (int) ($trialDays ?? 14);
?>
<div class="success-hero" role="status">
    <span class="success-hero__icon" aria-hidden="true">
        <svg width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="20" cy="20" r="19" stroke="currentColor" stroke-width="2"/>
            <path d="M12 20.5L17.2 25.5L28 14.5" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </span>
    <h1 class="auth-title" id="auth-title">Conta criada.</h1>
    <p class="auth-subtitle">Seu teste de <?= $trialDays ?> dias começou.</p>
</div>

<div class="success-box">
    <p><strong>E-mail confirmado:</strong> <?= e($email) ?></p>
    <p>Você já pode entrar no Blue Box com o e-mail e a senha cadastrados. Por segurança, não autenticamos você automaticamente.</p>
</div>

<a class="btn btn--primary btn--block" href="<?= e(url('/login')) ?>">Ir para o login</a>

<p class="auth-footnote">O teste termina em <?= $trialDays ?> dias corridos a partir de agora.</p>
