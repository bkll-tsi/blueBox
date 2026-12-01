<?php

declare(strict_types=1);

use App\Models\Usuario;

/** @var Usuario $usuario */
$usuario = $usuario instanceof Usuario ? $usuario : null;
$nome = $usuario?->nome ?? '';
$empresa = $usuario?->conta->nomeEmpresa ?? '';
$trialFim = $usuario?->conta->trialFim;
?>
<div class="login-card" style="max-width: 480px; margin: 0 auto;">
    <h1 class="auth-title" id="auth-title">Olá, <?= e($nome) ?>!</h1>
    <p class="auth-subtitle">Você está conectado à conta <strong><?= e($empresa) ?></strong>.</p>

    <div class="alert alert--info" role="status">
        <span>O painel completo chega nas próximas entregas. Por enquanto, esta tela confirma que o login e a sessão estão funcionando.</span>
    </div>

    <?php if ($trialFim !== null): ?>
        <p class="auth-subtitle">Teste gratuito válido até <strong><?= e($trialFim->format('d/m/Y')) ?></strong>.</p>
    <?php endif; ?>

    <form class="auth-form" method="post" action="<?= e(url('/logout')) ?>">
        <?= csrf_field() ?>
        <button class="btn btn--ghost btn--block" type="submit">Sair da conta</button>
    </form>
</div>
