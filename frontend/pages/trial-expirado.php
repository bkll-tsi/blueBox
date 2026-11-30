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
    <h1 class="auth-title" id="auth-title">Seu teste terminou</h1>
    <p class="auth-subtitle">
        O período de teste da conta <strong><?= e($empresa) ?></strong> terminou<?php if ($trialFim !== null): ?>
            em <strong><?= e($trialFim->format('d/m/Y')) ?></strong><?php endif; ?>.
    </p>

    <div class="alert alert--warning" role="alert">
        <span>Regularize o plano para voltar a usar o Blue Box. Fale com o administrador da conta para reativar o acesso.</span>
    </div>

    <p class="auth-subtitle">Você continua conectado como <strong><?= e($nome) ?></strong>.</p>

    <form class="auth-form" method="post" action="<?= e(url('/logout')) ?>">
        <?= csrf_field() ?>
        <button class="btn btn--ghost btn--block" type="submit">Sair da conta</button>
    </form>
</div>
