<?php

declare(strict_types=1);

$authVariant = 'password';
?>
<div class="recovery-card recovery-card--success">
    <div class="recovery-content recovery-content--success">
        <span class="recovery-success-icon" aria-hidden="true">
            <span class="recovery-success-check"></span>
        </span>

        <div class="recovery-success-heading">
            <h1 class="recovery-success-title" id="auth-title">Senha redefinida!</h1>
            <p class="recovery-success-subtitle">Tudo pronto. Use sua nova senha para entrar.</p>
        </div>

        <div class="recovery-success-actions">
            <a class="recovery-button recovery-button--compact recovery-button--round" href="<?= e(url('/login')) ?>">
                Ir para o login
            </a>
            <p class="recovery-success-note">Dica: guarde sua senha em um gerenciador de senhas.</p>
        </div>
    </div>
</div>
