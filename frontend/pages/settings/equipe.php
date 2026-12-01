<?php

declare(strict_types=1);

use App\DTO\TeamMember;

/**
 * Tela de equipe: vagas, convites, colaboradores e permissões.
 *
 * @var \App\Models\Usuario $usuario
 * @var array<int, TeamMember> $membros
 * @var \App\DTO\SeatUsage $uso
 * @var array<string, string> $errors
 * @var string $oldEmail
 * @var string $oldNome
 * @var bool $podeConvidar
 * @var bool $limiteAtingido
 */
$agora = new DateTimeImmutable();
$percentual = $uso->limite > 0 ? min(100, (int) round($uso->total / $uso->limite * 100)) : 0;
$rotuloVagas = $uso->limite === 1 ? 'vaga' : 'vagas';
$erroEmail = error_for($errors, 'email');
$erroNome = error_for($errors, 'nome');
$erroGeral = (string) ($errors['geral'] ?? '');
$emailInvalido = has_error($errors, 'email');
$nomeInvalido = has_error($errors, 'nome');

$expiraInfo = static function (?DateTimeImmutable $expira) use ($agora): array {
    if ($expira === null) {
        return ['data' => '—', 'restante' => ''];
    }

    $segundos = $expira->getTimestamp() - $agora->getTimestamp();
    $horas = max(0, (int) ceil($segundos / 3600));

    return [
        'data' => $expira->format('d/m/Y H:i'),
        'restante' => $segundos <= 0 ? 'expirado' : 'expira em ' . $horas . ' h',
    ];
};

$statusBadge = static function (TeamMember $membro): array {
    if ($membro->isAdmin()) {
        return ['classe' => 'team-badge--admin', 'label' => 'Titular'];
    }

    if ($membro->isConvite()) {
        return ['classe' => 'team-badge--pending', 'label' => 'Convite pendente'];
    }

    if ($membro->isAtivo()) {
        return ['classe' => 'team-badge--active', 'label' => 'Ativo'];
    }

    if ($membro->isPendente()) {
        return ['classe' => 'team-badge--pending', 'label' => 'Pendente'];
    }

    return ['classe' => 'team-badge--inactive', 'label' => 'Inativo'];
};
?>
<link rel="stylesheet" href="<?= e(asset('css/team.css')) ?>">

<div class="team-page" data-team data-csrf="<?= e(csrf_token()) ?>">
    <div class="page-head">
        <h1 class="page-title">Equipe e permissões</h1>
        <p class="page-subtitle">
            Convide colaboradores, acompanhe as vagas do seu porte e defina o que cada pessoa pode fazer com os negócios.
        </p>
    </div>

    <?php if ($erroGeral !== ''): ?>
        <div class="alert alert--error" role="alert"><?= e($erroGeral) ?></div>
    <?php endif; ?>

    <section class="panel-card team-seat" aria-labelledby="team-seat-titulo">
        <div class="team-seat__head">
            <div>
                <p class="page-eyebrow">Vagas do porte</p>
                <h2 id="team-seat-titulo" class="section-title">Ocupação da equipe</h2>
                <p class="team-seat__legend">
                    O titular não ocupa vaga. A contagem inclui convites pendentes válidos.
                </p>
            </div>
            <p class="team-seat__value" aria-label="<?= e((string) $uso->total) ?> de <?= e((string) $uso->limite) ?> vagas em uso">
                <strong><?= e((string) $uso->total) ?></strong>
                <span>de <?= e((string) $uso->limite) ?> <?= e($rotuloVagas) ?></span>
            </p>
        </div>

        <div
            class="team-seat__bar<?= $percentual >= 100 ? ' is-full' : '' ?>"
            role="progressbar"
            aria-valuemin="0"
            aria-valuemax="<?= e((string) max(0, $uso->limite, $uso->total)) ?>"
            aria-valuenow="<?= e((string) $uso->total) ?>"
            aria-label="Vagas utilizadas"
        >
            <span style="width: <?= e((string) $percentual) ?>%"></span>
        </div>

        <p class="team-seat__breakdown">
            <strong><?= e((string) $uso->ativos) ?></strong> colaborador(es) ativo(s)
            <span aria-hidden="true">·</span>
            <strong><?= e((string) $uso->pendentes) ?></strong> convite(s) pendente(s)
        </p>
    </section>

    <section class="panel-card" aria-labelledby="team-convite-titulo">
        <div class="section-head">
            <h2 id="team-convite-titulo" class="section-title">Convidar colaborador</h2>
            <span class="section-hint">O convite é válido por 48 horas.</span>
        </div>

        <form method="post" action="<?= e(url('/configuracoes/equipe/convites')) ?>" class="team-invite">
            <?= csrf_field() ?>

            <div class="field<?= $emailInvalido ? ' field--error' : '' ?>">
                <label for="team-invite-email">E-mail</label>
                <input
                    id="team-invite-email"
                    name="email"
                    type="email"
                    value="<?= e($oldEmail) ?>"
                    maxlength="180"
                    autocomplete="email"
                    placeholder="pessoa@empresa.com"
                    required
                    <?= $emailInvalido ? 'aria-invalid="true" aria-describedby="team-invite-email-error"' : '' ?>
                    <?= !$podeConvidar ? 'disabled' : '' ?>
                >
                <?php if ($emailInvalido): ?>
                    <p class="field__error" id="team-invite-email-error"><?= e($erroEmail) ?></p>
                <?php endif; ?>
            </div>

            <div class="field<?= $nomeInvalido ? ' field--error' : '' ?>">
                <label for="team-invite-nome">Nome (opcional)</label>
                <input
                    id="team-invite-nome"
                    name="nome"
                    type="text"
                    value="<?= e($oldNome) ?>"
                    maxlength="160"
                    autocomplete="name"
                    placeholder="Como a pessoa será exibida"
                    <?= $nomeInvalido ? 'aria-invalid="true" aria-describedby="team-invite-nome-error"' : '' ?>
                    <?= !$podeConvidar ? 'disabled' : '' ?>
                >
                <?php if ($nomeInvalido): ?>
                    <p class="field__error" id="team-invite-nome-error"><?= e($erroNome) ?></p>
                <?php endif; ?>
            </div>

            <button class="btn btn--primary team-invite__submit" type="submit" <?= !$podeConvidar ? 'disabled' : '' ?>>
                Enviar convite
            </button>
        </form>

        <?php if ($limiteAtingido): ?>
            <p class="team-notice" role="status">
                <?php if ($uso->limite < 1): ?>
                    O porte da conta não permite convites no momento. Fale com o suporte se precisar de ajuda.
                <?php else: ?>
                    Limite de vagas atingido (<?= e((string) $uso->total) ?> de <?= e((string) $uso->limite) ?>).
                    Inative um acesso ou cancele um convite para liberar espaço.
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </section>

    <section aria-labelledby="team-equipe-titulo">
        <div class="section-head">
            <h2 id="team-equipe-titulo" class="section-title">Pessoas e convites</h2>
            <span class="section-hint">As permissões passam a valer na próxima ação de cada pessoa.</span>
        </div>

        <?php if ($membros === []): ?>
            <?php
            $title = 'Nenhum colaborador ainda';
            $description = 'Convide a primeira pessoa para começar a dividir a operação.';
            $icon = 'users';
            $ctaLabel = null;
            $ctaUrl = null;
            $ctaHint = null;
            require BASE_PATH . '/frontend/components/ui/empty-state.php';
            ?>
        <?php else: ?>
            <div class="team-table-wrap" role="region" aria-label="Equipe e convites" tabindex="0">
                <table class="team-table">
                    <thead>
                        <tr>
                            <th scope="col">Nome / e-mail</th>
                            <th scope="col">Status</th>
                            <th scope="col">Permissões</th>
                            <th scope="col">Expira em</th>
                            <th scope="col">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($membros as $membro): ?>
                            <?php
                            $badge = $statusBadge($membro);
                            $nomeExibicao = $membro->nomeCompleto() !== '' ? $membro->nomeCompleto() : $membro->email;
                            $expira = $expiraInfo($membro->expiraEm);
                            ?>
                            <tr>
                                <td>
                                    <div class="team-identity">
                                        <span class="team-avatar" aria-hidden="true"><?= e($membro->iniciais()) ?></span>
                                        <span class="team-identity__text">
                                            <span class="team-identity__name"><?= e($nomeExibicao) ?></span>
                                            <span class="team-identity__email"><?= e($membro->email) ?></span>
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <span class="badge team-badge <?= e($badge['classe']) ?>"><?= e($badge['label']) ?></span>
                                </td>

                                <td>
                                    <?php if ($membro->isAdmin()): ?>
                                        <span class="team-perm-note">Acesso total</span>
                                    <?php elseif (!$membro->isAtivo()): ?>
                                        <span class="team-perm-note">
                                            <?= $membro->isConvite() ? 'Definidas após o aceite' : 'Permissões mantidas' ?>
                                        </span>
                                    <?php else: ?>
                                        <form
                                            method="post"
                                            action="<?= e(url('/configuracoes/equipe/' . $membro->id . '/permissoes')) ?>"
                                            class="team-permissions"
                                            data-permissions-form
                                            data-csrf="<?= e(csrf_token()) ?>"
                                            aria-label="Permissões de <?= e($nomeExibicao) ?>"
                                        >
                                            <?= csrf_field() ?>

                                            <div class="team-perms" role="group" aria-label="Permissões de <?= e($nomeExibicao) ?>">
                                                <label class="team-switch">
                                                    <input
                                                        type="checkbox"
                                                        name="editar"
                                                        value="1"
                                                        role="switch"
                                                        aria-checked="<?= $membro->podeEditarNegocio ? 'true' : 'false' ?>"
                                                        <?= $membro->podeEditarNegocio ? 'checked' : '' ?>
                                                    >
                                                    <span class="team-switch__track" aria-hidden="true"></span>
                                                    <span class="team-switch__label">Editar</span>
                                                </label>

                                                <label class="team-switch">
                                                    <input
                                                        type="checkbox"
                                                        name="excluir"
                                                        value="1"
                                                        role="switch"
                                                        aria-checked="<?= $membro->podeExcluirNegocio ? 'true' : 'false' ?>"
                                                        <?= $membro->podeExcluirNegocio ? 'checked' : '' ?>
                                                    >
                                                    <span class="team-switch__track" aria-hidden="true"></span>
                                                    <span class="team-switch__label">Excluir</span>
                                                </label>

                                                <label class="team-switch">
                                                    <input
                                                        type="checkbox"
                                                        name="fechar"
                                                        value="1"
                                                        role="switch"
                                                        aria-checked="<?= $membro->podeFecharNegocio ? 'true' : 'false' ?>"
                                                        <?= $membro->podeFecharNegocio ? 'checked' : '' ?>
                                                    >
                                                    <span class="team-switch__track" aria-hidden="true"></span>
                                                    <span class="team-switch__label">Fechar</span>
                                                </label>
                                            </div>

                                            <button class="team-action team-action--save" type="submit" data-permissions-save>
                                                Salvar permissões
                                            </button>

                                            <p class="team-perm-status" role="status" aria-live="polite" data-permission-status></p>
                                        </form>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($membro->isConvite()): ?>
                                        <span class="team-expiry">
                                            <?= e($expira['data']) ?>
                                            <small><?= e($expira['restante']) ?></small>
                                        </span>
                                    <?php else: ?>
                                        <span class="team-expiry team-expiry--muted">—</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="team-actions">
                                        <?php if ($membro->isConvite()): ?>
                                            <form method="post" action="<?= e(url('/configuracoes/equipe/convites/' . $membro->id . '/reenviar')) ?>">
                                                <?= csrf_field() ?>
                                                <button class="team-action" type="submit">Reenviar</button>
                                            </form>

                                            <form
                                                method="post"
                                                action="<?= e(url('/configuracoes/equipe/convites/' . $membro->id . '/cancelar')) ?>"
                                                data-confirm
                                                data-confirm-title="Cancelar convite"
                                                data-confirm-message="Cancelar o convite de <?= e($membro->email) ?>? O link enviado deixará de funcionar."
                                                data-confirm-label="Cancelar convite"
                                            >
                                                <?= csrf_field() ?>
                                                <button class="team-action team-action--danger" type="submit">Cancelar</button>
                                            </form>
                                        <?php elseif ($membro->isAdmin()): ?>
                                            <span class="team-perm-note">—</span>
                                        <?php elseif ($membro->isInativo()): ?>
                                            <form method="post" action="<?= e(url('/configuracoes/equipe/' . $membro->id . '/reativar')) ?>">
                                                <?= csrf_field() ?>
                                                <button class="team-action" type="submit">
                                                    Reativar acesso
                                                </button>
                                            </form>
                                        <?php elseif ($membro->isAtivo()): ?>
                                            <form
                                                method="post"
                                                action="<?= e(url('/configuracoes/equipe/' . $membro->id . '/remover')) ?>"
                                                data-confirm
                                                data-confirm-title="Inativar acesso"
                                                data-confirm-message="Inativar o acesso de <?= e($nomeExibicao) ?>? A pessoa deixa de entrar no sistema, mas o cadastro e as permissões são mantidos."
                                                data-confirm-label="Inativar acesso"
                                            >
                                                <?= csrf_field() ?>
                                                <button class="team-action team-action--danger" type="submit">Inativar acesso</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <dialog class="team-dialog" data-team-dialog aria-labelledby="team-dialog-titulo">
        <form method="dialog" class="team-dialog__form">
            <h2 class="team-dialog__title" id="team-dialog-titulo" data-dialog-title>Confirmar ação</h2>
            <p class="team-dialog__text" data-dialog-message></p>
            <div class="team-dialog__actions">
                <button class="btn btn--ghost" type="submit" value="cancel">Cancelar</button>
                <button class="btn btn--danger" type="submit" value="confirm" data-dialog-confirm>Confirmar</button>
            </div>
        </form>
    </dialog>
</div>

<script type="module" src="<?= e(asset('js/modules/team.js')) ?>"></script>
