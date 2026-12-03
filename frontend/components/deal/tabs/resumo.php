<?php

declare(strict_types=1);

use App\Support\Money;

/**
 * Aba Resumo: dados, saúde e resumo determinístico.
 *
 * Estrutura visual alinhada ao frame "03 · Detalhe do negócio (modal)".
 *
 * @var \App\DTO\DealDetail $detail
 * @var bool $admin
 * @var string|null $tasksUrl
 */

$neg = $detail->negocio;
$clienteLocal = implode('/', array_filter(
    [$neg->clienteCidade, $neg->clienteUf],
    static fn ($parte): bool => is_string($parte) && $parte !== ''
));
$responsavel = trim($neg->responsavelNome . ' ' . $neg->responsavelSobrenome);
$criadoEm = $neg->criadoEm?->format('Y-m-d H:i:s');
$previsao = $neg->previsaoFechamento;
$ultimaInteracao = $detail->ultimaInteracao?->format('Y-m-d H:i:s');
$valor = $admin
    ? ($neg->valorCentavos === null ? 'Sem valor' : Money::format($neg->valorCentavos))
    : null;
?>
<div class="deal-resumo">
    <h2 class="deal-summary-title">Resumo inteligente</h2>
    <div class="deal-summary-box">
        <p><?= nl2br(e($detail->resumo), false) ?></p>
    </div>

    <div class="deal-resumo__columns">
        <section class="deal-section deal-section--data" aria-labelledby="deal-data-title">
            <h2 class="deal-section__title" id="deal-data-title">Dados do negócio</h2>

            <dl class="deal-data">
                <div class="deal-data__item">
                    <dt>Cliente</dt>
                    <dd><?= e($neg->clienteNome !== '' ? $neg->clienteNome : 'Não informado') ?></dd>
                </div>

                <div class="deal-data__item">
                    <dt>E-mail</dt>
                    <dd>
                        <?php if ($detail->clienteEmail !== null): ?>
                            <a href="mailto:<?= e($detail->clienteEmail) ?>"><?= e($detail->clienteEmail) ?></a>
                        <?php else: ?>
                            Não informado
                        <?php endif; ?>
                    </dd>
                </div>

                <div class="deal-data__item">
                    <dt>Telefone</dt>
                    <dd>
                        <?php if ($detail->clienteTelefone !== null): ?>
                            <a href="tel:<?= e(preg_replace('/\D+/', '', $detail->clienteTelefone) ?? '') ?>"><?= e($detail->clienteTelefone) ?></a>
                        <?php else: ?>
                            Não informado
                        <?php endif; ?>
                    </dd>
                </div>

                <?php if ($clienteLocal !== ''): ?>
                    <div class="deal-data__item">
                        <dt>Local</dt>
                        <dd><?= e($clienteLocal) ?></dd>
                    </div>
                <?php endif; ?>

                <div class="deal-data__item">
                    <dt>Etapa</dt>
                    <dd data-deal-etapa-label><?= e($neg->etapaLabel) ?></dd>
                </div>

                <div class="deal-data__item">
                    <dt>Responsável</dt>
                    <dd><?= e($responsavel !== '' ? $responsavel : 'Não informado') ?></dd>
                </div>

                <div class="deal-data__item">
                    <dt>Serviço</dt>
                    <dd><?= e($neg->servicoNome !== null && $neg->servicoNome !== '' ? $neg->servicoNome : 'Não informado') ?></dd>
                </div>

                <div class="deal-data__item">
                    <dt>Previsão de fechamento</dt>
                    <dd>
                        <?= e(date_br($previsao)) ?>
                        <?php if ($neg->atrasado): ?>
                            <span class="deal-pill deal-pill--danger">Atrasada</span>
                        <?php endif; ?>
                    </dd>
                </div>

                <div class="deal-data__item">
                    <dt>Origem</dt>
                    <dd><?= e($neg->origemLabel) ?></dd>
                </div>

                <div class="deal-data__item">
                    <dt>Concorrente</dt>
                    <dd><?= e($neg->concorrente !== null && $neg->concorrente !== '' ? $neg->concorrente : 'Não informado') ?></dd>
                </div>

                <div class="deal-data__item">
                    <dt>Pagamento</dt>
                    <dd><?= e($neg->condicaoPagamento !== null && $neg->condicaoPagamento !== '' ? $neg->condicaoPagamento : 'Não informada') ?></dd>
                </div>

                <?php if ($admin): ?>
                    <div class="deal-data__item">
                        <dt>Valor</dt>
                        <dd><?= e((string) $valor) ?></dd>
                    </div>
                <?php endif; ?>

                <div class="deal-data__item">
                    <dt>Criado em</dt>
                    <dd><?= e(datetime_br($criadoEm)) ?></dd>
                </div>

                <?php if ($ultimaInteracao !== null): ?>
                    <div class="deal-data__item">
                        <dt>Última interação</dt>
                        <dd><?= e(datetime_br($ultimaInteracao)) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>
        </section>

        <?php if ($tasksUrl !== null): ?>
            <section class="deal-tasks-card">
                <div
                    class="deal-slot"
                    id="deal-tasks"
                    data-deal-slot="tasks"
                    data-url="<?= e($tasksUrl) ?>"
                    aria-live="polite"
                ></div>
            </section>
        <?php else: ?>
            <section class="deal-tasks-card" aria-labelledby="deal-tasks-title">
                <h2 class="deal-section__title" id="deal-tasks-title">Tarefas</h2>
                <div class="deal-slot" id="deal-tasks" data-deal-slot="tasks">
                    <p class="deal-empty">Nenhuma tarefa cadastrada.</p>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>
