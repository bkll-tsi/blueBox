<?php

declare(strict_types=1);

use App\Models\Enums\EtapaNegocio;
use App\Models\Negocio;
use App\Services\DealOutcomeService;
use App\Support\Money;

/**
 * Barra de ações e modais de ganho/perda do negócio (TASK-18).
 *
 * O fragmento é carregado no encaixe `#deal-actions`. Sem JavaScript, os
 * formulários da barra e o bloco <noscript> fazem POST tradicional; com
 * JavaScript, os mesmos endpoints são usados em modal.
 *
 * @var Negocio $negocio
 * @var bool $admin
 * @var bool $podeFechar
 * @var string $actionsUrl
 * @var string $detailUrl
 * @var array<int, \App\Models\MotivoPerda> $motivosPerda
 */

$aberto = $negocio->estaAberto();
$etapaFechamento = $negocio->etapa === EtapaNegocio::Fechamento;
$temValor = $negocio->valorCentavos !== null;
$temServico = $negocio->servicoId !== null && $negocio->servicoId > 0;
$podeGanhar = $aberto && $etapaFechamento && $temValor;

$bloqueioGanho = '';

if ($aberto && !$etapaFechamento) {
    $bloqueioGanho = DealOutcomeService::MSG_ETAPA;
} elseif ($aberto && !$temValor) {
    $bloqueioGanho = DealOutcomeService::MSG_VALOR;
}

$statusLabel = match ($negocio->status) {
    Negocio::STATUS_GANHO => 'Ganho',
    Negocio::STATUS_PERDIDO => 'Perdido',
    default => 'Em aberto',
};

$statusTone = match ($negocio->status) {
    Negocio::STATUS_GANHO => 'success',
    Negocio::STATUS_PERDIDO => 'danger',
    default => 'neutral',
};

$ganhoUrl = url('/funil/negocios/' . $negocio->id . '/ganho');
$perdaUrl = url('/funil/negocios/' . $negocio->id . '/perdido');
$reasonsUrl = url('/funil/negocios/' . $negocio->id . '/motivos');
$cliente = $negocio->clienteNome !== null && $negocio->clienteNome !== ''
    ? $negocio->clienteNome
    : 'cliente';
$servico = $negocio->servicoNome !== null && $negocio->servicoNome !== ''
    ? $negocio->servicoNome
    : 'serviço vinculado';
$valor = $admin && $temValor ? Money::format($negocio->valorCentavos) : null;
$motivoAtual = $negocio->motivoPerda;
?>
<link rel="stylesheet" href="<?= e(asset('css/deal-outcome.css')) ?>">

<div
    class="deal-outcome"
    data-deal-outcome
    data-actions-url="<?= e($actionsUrl) ?>"
    data-detail-url="<?= e($detailUrl) ?>"
    data-funnel-url="<?= e(url('/funil')) ?>"
    data-negocio-id="<?= e((string) $negocio->id) ?>"
>
    <div class="deal-outcome__bar">
        <?php if ($aberto && $podeFechar): ?>
            <form
                class="deal-outcome__form deal-outcome__form--lose"
                method="post"
                action="<?= e($perdaUrl) ?>"
                data-outcome-form="perda"
            >
                <?= csrf_field() ?>
                <button
                    class="deal-outcome__button deal-outcome__button--lose"
                    type="submit"
                    data-outcome-open="perda"
                >Marcar como perdido</button>
            </form>

            <form
                class="deal-outcome__form deal-outcome__form--win"
                method="post"
                action="<?= e($ganhoUrl) ?>"
                data-outcome-form="ganho"
            >
                <?= csrf_field() ?>
                <button
                    class="deal-outcome__button deal-outcome__button--win"
                    type="submit"
                    data-outcome-open="ganho"
                    <?= $podeGanhar ? '' : 'disabled' ?>
                    <?= $bloqueioGanho !== '' ? 'title="' . e($bloqueioGanho) . '"' : '' ?>
                >Ganhar negócio</button>
            </form>
        <?php else: ?>
            <div class="deal-outcome__state">
                <span class="deal-outcome__status deal-outcome__status--<?= e($statusTone) ?>">
                    <?= e($statusLabel) ?>
                </span>

                <?php if ($negocio->status === Negocio::STATUS_PERDIDO && $motivoAtual !== null): ?>
                    <span class="deal-outcome__reason">Motivo: <?= e($motivoAtual) ?></span>
                <?php elseif ($negocio->status === Negocio::STATUS_GANHO): ?>
                    <span class="deal-outcome__reason">Negócio encerrado com sucesso.</span>
                <?php else: ?>
                    <span class="deal-outcome__reason">Encerre o negócio quando a decisão estiver tomada.</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <p class="deal-outcome__toast" data-outcome-toast role="status" aria-live="polite" hidden></p>

    <?php if ($aberto && $podeFechar): ?>
        <dialog
            class="deal-outcome-dialog"
            data-outcome-dialog="ganho"
            aria-labelledby="deal-outcome-win-title"
            aria-describedby="deal-outcome-win-desc"
        >
            <form
                class="deal-outcome-dialog__form"
                method="post"
                action="<?= e($ganhoUrl) ?>"
                data-outcome-dialog-form="ganho"
            >
                <?= csrf_field() ?>

                <h2 class="deal-outcome-dialog__title" id="deal-outcome-win-title">Marcar como ganho?</h2>
                <p class="deal-outcome-dialog__text" id="deal-outcome-win-desc">
                    O negócio <strong><?= e($negocio->titulo) ?></strong> de
                    <strong><?= e($cliente) ?></strong> será encerrado como ganho e não poderá ser reaberto.
                </p>

                <dl class="deal-outcome-dialog__summary">
                    <div>
                        <dt>Cliente</dt>
                        <dd><?= e($cliente) ?></dd>
                    </div>
                    <div>
                        <dt>Etapa</dt>
                        <dd><?= e($negocio->etapa->label()) ?></dd>
                    </div>
                    <?php if ($valor !== null): ?>
                        <div>
                            <dt>Valor</dt>
                            <dd><?= e($valor) ?></dd>
                        </div>
                    <?php endif; ?>
                    <div>
                        <dt>Serviço</dt>
                        <dd><?= e($negocio->servicoNome ?? 'Não informado') ?></dd>
                    </div>
                </dl>

                <?php if ($temServico): ?>
                    <p class="deal-outcome-dialog__notice">
                        Uma execução de <strong><?= e($servico) ?></strong> será criada automaticamente
                        com status <strong>Planejado</strong>.
                    </p>
                <?php endif; ?>

                <p class="deal-outcome-dialog__feedback" data-outcome-feedback role="alert" hidden></p>

                <div class="deal-outcome-dialog__actions">
                    <button class="deal-outcome-dialog__action" type="button" data-outcome-close>Cancelar</button>
                    <button class="deal-outcome-dialog__action deal-outcome-dialog__action--primary" type="submit">
                        Confirmar ganho
                    </button>
                </div>
            </form>
        </dialog>

        <dialog
            class="deal-outcome-dialog"
            data-outcome-dialog="perda"
            aria-labelledby="deal-outcome-loss-title"
            aria-describedby="deal-outcome-loss-desc"
        >
            <form
                class="deal-outcome-dialog__form"
                method="post"
                action="<?= e($perdaUrl) ?>"
                data-outcome-dialog-form="perda"
            >
                <?= csrf_field() ?>

                <h2 class="deal-outcome-dialog__title" id="deal-outcome-loss-title">Marcar como perdido?</h2>
                <p class="deal-outcome-dialog__text" id="deal-outcome-loss-desc">
                    Informe o motivo da perda do negócio <strong><?= e($negocio->titulo) ?></strong>.
                    Esta ação é terminal.
                </p>

                <div
                    class="deal-outcome-reasons"
                    data-loss-reasons
                    data-reasons-url="<?= e($reasonsUrl) ?>"
                    data-bulk-delete-url="<?= e($reasonsUrl . '/excluir') ?>"
                >
                    <div class="deal-outcome-reasons__head">
                        <div class="deal-outcome-reasons__tools">
                            <button
                                class="deal-outcome-reasons__icon"
                                type="button"
                                data-loss-reason-add
                                aria-expanded="false"
                                aria-controls="deal-outcome-reason-create"
                                title="Adicionar motivo"
                                aria-label="Adicionar motivo de perda"
                            >+</button>
                        </div>
                        <span class="deal-outcome-reasons__title">Motivo da perda</span>
                    </div>

                    <div class="deal-outcome-reasons__create" id="deal-outcome-reason-create" data-loss-reason-create hidden>
                        <label class="sr-only" for="deal-outcome-reason-title">Nome do novo motivo</label>
                        <input
                            id="deal-outcome-reason-title"
                            type="text"
                            maxlength="<?= e((string) \App\Services\LossReasonService::NOME_MAXIMO) ?>"
                            placeholder="Exemplo"
                            autocomplete="off"
                            data-loss-reason-title
                        >
                        <button class="deal-outcome-reasons__create-button" type="button" data-loss-reason-submit>Criar</button>
                    </div>

                    <p class="deal-outcome-reasons__feedback" data-loss-reason-feedback role="alert" hidden></p>

                    <ul class="deal-outcome-reasons__list" data-loss-reason-list>
                        <?php foreach ($motivosPerda as $motivo): ?>
                            <?php
                            $motivoId = $motivo->id;
                            $custom = !$motivo->padrao && $motivoId !== null;
                            $deleteReasonUrl = $custom
                                ? $reasonsUrl . '/' . $motivoId . '/excluir'
                                : '';
                            ?>
                            <li
                                class="deal-outcome-reason<?= $custom ? ' is-custom' : '' ?>"
                                data-loss-reason
                                data-reason-id="<?= e((string) ($motivoId ?? '')) ?>"
                                data-reason-name="<?= e($motivo->nome) ?>"
                                data-reason-custom="<?= $custom ? '1' : '0' ?>"
                                <?= $custom ? 'data-delete-url="' . e($deleteReasonUrl) . '"' : '' ?>
                            >
                                <label class="deal-outcome-reason__label">
                                    <input
                                        class="deal-outcome-reason__input"
                                        type="checkbox"
                                        name="motivo_perda[]"
                                        value="<?= e($motivo->nome) ?>"
                                        data-loss-reason-check
                                    >
                                    <span class="deal-outcome-reason__box" aria-hidden="true"></span>
                                    <span class="deal-outcome-reason__name"><?= e($motivo->nome) ?></span>
                                    <?php if ($custom): ?>
                                        <span class="deal-outcome-reason__badge">Criado por você</span>
                                    <?php endif; ?>
                                </label>

                                <?php if ($custom): ?>
                                    <button
                                        class="deal-outcome-reason__delete"
                                        type="button"
                                        data-loss-reason-delete
                                        aria-label="Excluir motivo <?= e($motivo->nome) ?>"
                                    >
                                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                            <path d="M3 4h10M6 4V2.5A.5.5 0 0 1 6.5 2h3a.5.5 0 0 1 .5.5V4m-6 0 .5 9a1 1 0 0 0 1 1h5a1 1 0 0 0 1-1L12 4M6.5 7v4M9.5 7v4" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </button>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <button class="deal-outcome-reasons__bulk" type="button" data-loss-reason-bulk hidden>
                        Remover selecionados (0)
                    </button>
                </div>

                <p class="deal-outcome-dialog__feedback" data-outcome-feedback role="alert" hidden></p>

                <div class="deal-outcome-dialog__actions">
                    <button class="deal-outcome-dialog__action" type="button" data-outcome-close>Cancelar</button>
                    <button
                        class="deal-outcome-dialog__action deal-outcome-dialog__action--danger"
                        type="submit"
                        data-outcome-loss-submit
                    >
                        Confirmar perda
                    </button>
                </div>
            </form>
        </dialog>
    <?php endif; ?>

    <noscript>
        <?php if ($aberto && $podeFechar): ?>
            <div class="deal-outcome__noscript">
                <form method="post" action="<?= e($ganhoUrl) ?>">
                    <?= csrf_field() ?>
                    <button
                        class="deal-outcome__button deal-outcome__button--win"
                        type="submit"
                        <?= $podeGanhar ? '' : 'disabled' ?>
                        <?= $bloqueioGanho !== '' ? 'title="' . e($bloqueioGanho) . '"' : '' ?>
                    >Confirmar ganho</button>
                </form>

                <form method="post" action="<?= e($perdaUrl) ?>">
                    <?= csrf_field() ?>
                    <label for="deal-outcome-motivo-noscript">Motivo da perda</label>
                    <textarea
                        id="deal-outcome-motivo-noscript"
                        name="motivo_perda"
                        rows="2"
                        minlength="3"
                        maxlength="255"
                        required
                    ></textarea>
                    <label for="deal-outcome-concorrente-noscript">Concorrente (opcional)</label>
                    <input
                        id="deal-outcome-concorrente-noscript"
                        name="concorrente"
                        type="text"
                        maxlength="160"
                    >
                    <button class="deal-outcome__button deal-outcome__button--lose" type="submit">
                        Confirmar perda
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </noscript>
</div>
