<?php

declare(strict_types=1);

use App\Models\Conta;
use App\Models\Usuario;

/**
 * Tela de trial encerrado com o plano indicado para o porte (TASK-08).
 *
 * @var Conta $conta
 * @var Usuario $usuario
 * @var array{porte:string,codigo:string,nome:string,limite:int} $plano
 * @var string $linkContratacao
 */
$trialFim = $conta->trialFim;
$statusLabel = $conta->statusConta->isBloqueado() ? 'Conta bloqueada' : 'Teste encerrado';
$nomeUsuario = trim($usuario->nome . ' ' . $usuario->sobrenome);
?>
<link rel="stylesheet" href="<?= e(asset('css/trial.css')) ?>">

<div class="trial-card">
    <span class="trial-card__icon" aria-hidden="true">
        <?php $icon = 'calendar'; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
    </span>

    <h1 class="auth-title trial-card__title" id="auth-title">Seu teste de 14 dias terminou</h1>

    <p class="auth-subtitle trial-card__lead">
        O período de teste da conta <strong><?= e($conta->nomeEmpresa) ?></strong> terminou<?php if ($trialFim !== null): ?>
            em <strong><?= e($trialFim->format('d/m/Y')) ?></strong><?php endif; ?>.
        Para voltar a usar o Blue Box, é preciso ativar um plano.
    </p>

    <p class="trial-status" role="status">
        <span class="trial-status__dot" aria-hidden="true"></span>
        <span>Status atual: <strong><?= e($statusLabel) ?></strong></span>
    </p>

    <dl class="trial-facts">
        <div class="trial-fact">
            <dt>Plano indicado</dt>
            <dd><?= e($plano['nome']) ?></dd>
        </div>

        <div class="trial-fact">
            <dt>Limite de colaboradores</dt>
            <dd><?= e((string) $plano['limite']) ?> colaborador(es)</dd>
        </div>

        <div class="trial-fact trial-fact--wide">
            <dt>Seus dados</dt>
            <dd>Seus clientes, negócios e serviços continuam salvos. Nada é apagado ao finalizar o teste.</dd>
        </div>
    </dl>

    <section class="trial-steps" aria-labelledby="trial-steps-titulo">
        <h2 class="trial-steps__title" id="trial-steps-titulo">Como reativar o acesso</h2>
        <ol class="trial-steps__list">
            <li>Fale com o time comercial pelo
                <a href="<?= e($linkContratacao) ?>">comercial@bluebox.com.br</a>
                para contratar o <?= e($plano['nome']) ?>.
            </li>
            <li>Após a contratação, o time registra a ativação manualmente no sistema.</li>
            <li>Seu acesso é liberado e você volta a usar o painel normalmente.</li>
        </ol>
    </section>

    <?php if ($nomeUsuario !== ''): ?>
        <p class="trial-session">Você continua conectado como <strong><?= e($nomeUsuario) ?></strong>.</p>
    <?php endif; ?>

    <form class="trial-actions" method="post" action="<?= e(url('/logout')) ?>">
        <?= csrf_field() ?>
        <button class="trial-exit" type="submit">Sair</button>
    </form>
</div>
