<?php

declare(strict_types=1);

use App\Models\Conta;

/**
 * Zona de risco da conta — solicitação de exclusão (TASK-24).
 *
 * Incluído por TASK-07 com is_file(). Também pode ser renderizado pelo
 * AccountDeletionController quando a validação falha, recebendo
 * $deletionErrors.
 *
 * Sem JavaScript o formulário continua funcionando; o modal é apenas a
 * confirmação em duas etapas.
 *
 * @var Conta|null $conta
 * @var array<string, string>|null $deletionErrors
 */
$conta = $conta ?? null;
$deletionErrors = is_array($deletionErrors ?? null) ? $deletionErrors : [];
$jaSolicitada = $conta instanceof Conta && $conta->exclusaoSolicitadaEm !== null;
$solicitadaEm = $jaSolicitada ? $conta->exclusaoSolicitadaEm : null;
$firstDeletionError = first_error_field(array_diff_key($deletionErrors, ['geral' => true]));
$generalDeletionError = (string) ($deletionErrors['geral'] ?? '');

$senhaDescribedBy = 'account-deletion-senha-help';
if (has_error($deletionErrors, 'senha')) {
    $senhaDescribedBy .= ' account-deletion-senha-erro';
}

$confirmacaoDescribedBy = 'account-deletion-confirmacao-help';
if (has_error($deletionErrors, 'confirmacao')) {
    $confirmacaoDescribedBy .= ' account-deletion-confirmacao-erro';
}

$focarSenha = $firstDeletionError === 'senha'
    || ($firstDeletionError === null && $generalDeletionError !== '');
$focarConfirmacao = $firstDeletionError === 'confirmacao';
?>
<link rel="stylesheet" href="<?= e(asset('css/account-deletion.css')) ?>">

<section
    class="panel-card account-danger"
    aria-labelledby="account-deletion-titulo"
    data-account-deletion
>
    <div class="section-head">
        <div>
            <p class="page-eyebrow">Zona de risco</p>
            <h2 id="account-deletion-titulo" class="section-title">Solicitar exclusão da conta</h2>
        </div>
        <?php if ($jaSolicitada): ?>
            <span class="account-badge account-badge--blocked">Exclusão solicitada</span>
        <?php endif; ?>
    </div>

    <p class="account-danger__lead">
        O acesso será encerrado imediatamente. Os dados pessoais serão removidos após 30 dias.
        Esta ação não pode ser desfeita.
    </p>

    <?php if ($generalDeletionError !== ''): ?>
        <div class="alert alert--error" role="alert" tabindex="-1">
            <?= e($generalDeletionError) ?>
        </div>
    <?php endif; ?>

    <?php if ($jaSolicitada): ?>
        <div class="account-danger__state" role="status">
            <p>
                <strong>
                    Exclusão já solicitada em
                    <?= e($solicitadaEm !== null ? $solicitadaEm->format('d/m/Y H:i') : '—') ?>.
                </strong>
            </p>
            <p>
                O acesso desta conta está encerrado. A remoção dos dados pessoais ocorre em até
                30 dias após a solicitação. Não é possível cancelar a exclusão pelo sistema.
            </p>
        </div>
    <?php else: ?>
        <form
            method="post"
            action="<?= e(url('/configuracoes/conta/excluir')) ?>"
            class="account-form account-danger__form"
            data-deletion-form
        >
            <?= csrf_field() ?>

            <div class="form-grid">
                <div class="field<?= has_error($deletionErrors, 'senha') ? ' field--error' : '' ?>">
                    <label for="account-deletion-senha">Senha atual</label>
                    <input
                        id="account-deletion-senha"
                        name="senha"
                        type="password"
                        value=""
                        maxlength="128"
                        autocomplete="current-password"
                        required
                        aria-describedby="<?= e($senhaDescribedBy) ?>"
                        <?= $focarSenha ? 'autofocus' : '' ?>
                        <?= has_error($deletionErrors, 'senha') ? 'aria-invalid="true"' : '' ?>
                    >
                    <p class="field__help" id="account-deletion-senha-help">
                        Use a senha do administrador que está logado nesta sessão.
                    </p>
                    <?php if (has_error($deletionErrors, 'senha')): ?>
                        <p class="field__error" id="account-deletion-senha-erro" role="alert">
                            <?= e(error_for($deletionErrors, 'senha')) ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="field<?= has_error($deletionErrors, 'confirmacao') ? ' field--error' : '' ?>">
                    <label for="account-deletion-confirmacao">Confirmação</label>
                    <input
                        id="account-deletion-confirmacao"
                        name="confirmacao"
                        type="text"
                        value=""
                        maxlength="20"
                        autocomplete="off"
                        autocapitalize="characters"
                        spellcheck="false"
                        required
                        aria-describedby="<?= e($confirmacaoDescribedBy) ?>"
                        <?= $focarConfirmacao ? 'autofocus' : '' ?>
                        <?= has_error($deletionErrors, 'confirmacao') ? 'aria-invalid="true"' : '' ?>
                    >
                    <p class="field__help" id="account-deletion-confirmacao-help">
                        Digite <strong>EXCLUIR</strong> em maiúsculas para confirmar.
                    </p>
                    <?php if (has_error($deletionErrors, 'confirmacao')): ?>
                        <p class="field__error" id="account-deletion-confirmacao-erro" role="alert">
                            <?= e(error_for($deletionErrors, 'confirmacao')) ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="account-danger__actions">
                <button class="btn account-danger__button" type="submit" data-deletion-submit>
                    Solicitar exclusão
                </button>
            </div>
        </form>

        <dialog
            class="account-dialog account-deletion-dialog"
            data-deletion-dialog
            aria-labelledby="account-deletion-dialog-titulo"
        >
            <div class="account-dialog__form">
                <div class="account-dialog__head">
                    <div>
                        <p class="page-eyebrow">Confirmação final</p>
                        <h2 id="account-deletion-dialog-titulo" class="account-dialog__title">
                            Excluir a conta?
                        </h2>
                    </div>
                    <button
                        class="account-dialog__close"
                        type="button"
                        data-deletion-cancel
                        aria-label="Fechar"
                    >
                        <img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="16" height="16">
                    </button>
                </div>

                <p class="account-dialog__intro">
                    Ao confirmar, o acesso de todos os usuários desta conta será encerrado
                    imediatamente e a senha atual deixará de funcionar.
                </p>

                <ul class="account-deletion-dialog__list">
                    <li>Os dados continuam armazenados por 30 dias.</li>
                    <li>Depois do prazo, os dados pessoais são anonimizados ou removidos.</li>
                    <li>Não existe cancelamento da exclusão pelo sistema.</li>
                </ul>

                <div class="account-dialog__actions">
                    <button class="btn btn--ghost" type="button" data-deletion-cancel>
                        Voltar
                    </button>
                    <button class="btn account-danger__button" type="button" data-deletion-confirm>
                        Confirmar exclusão
                    </button>
                </div>
            </div>
        </dialog>

        <script type="module" src="<?= e(asset('js/modules/account-deletion.js')) ?>"></script>
    <?php endif; ?>
</section>
