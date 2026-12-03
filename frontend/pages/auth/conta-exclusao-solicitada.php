<?php

declare(strict_types=1);

/**
 * Confirmação neutra da solicitação de exclusão (TASK-24).
 *
 * A sessão já foi destruída. Esta página é pública e não exibe empresa,
 * e-mail, ID nem qualquer outro dado pessoal.
 *
 * @var string $pageTitle
 */
?>
<link rel="stylesheet" href="<?= e(asset('css/account-deletion.css')) ?>">

<div class="deletion-confirm">
    <span class="deletion-confirm__icon" aria-hidden="true">
        <svg width="34" height="34" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="20" cy="20" r="19" stroke="currentColor" stroke-width="2"/>
            <path d="M12 20.5L17.2 25.5L28 14.5" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </span>

    <div role="status">
        <h1 class="auth-title" id="auth-title">Solicitação registrada</h1>
        <p class="auth-subtitle">O acesso foi encerrado.</p>
    </div>

    <div class="deletion-confirm__box">
        <p>
            Os dados pessoais desta conta serão anonimizados ou removidos em até
            <strong>30 dias</strong>.
        </p>
        <p>
            Esta ação não pode ser desfeita. Se precisar de atendimento, procure o suporte
            antes do prazo de remoção.
        </p>
    </div>

    <a class="btn btn--primary btn--block" href="<?= e(url('/login')) ?>">Ir para o login</a>

    <p class="deletion-confirm__links">
        <a href="https://bluebox.com.br/privacidade" target="_blank" rel="noopener noreferrer">
            Política de privacidade
        </a>
        <a href="https://bluebox.com.br/termos" target="_blank" rel="noopener noreferrer">
            Termos de uso
        </a>
    </p>
</div>
