<?php

declare(strict_types=1);

use App\Models\Negocio;
use App\Models\Proposta;
use App\Models\PropostaItem;
use App\Models\Usuario;

/**
 * Aba Proposta do negócio (TASK-15).
 *
 * Layout baseado no frame "03c · Detalhe do negócio · Proposta": itens do
 * orçamento, totais, controle interno e bloco de aprovação. O histórico de
 * versões permanece abaixo, como seção própria. O convidado não recebe valores
 * nem custo/margem; o administrador registra novas versões.
 *
 * @var int $negocioId
 * @var Usuario $usuario
 * @var bool $admin
 * @var bool $podeGerenciar
 * @var Negocio|null $negocio
 * @var array<int, Proposta> $propostas
 * @var bool $podeRegistrar
 * @var array<string, string> $errors
 * @var array{descricao:string,condicao_pagamento:string,valor:string,itens:array<int,array<string,string>>,desconto_percentual:string,custo_estimado:string} $valores
 * @var string $propsUrl
 * @var int $destaqueId
 */

$admin = (bool) ($admin ?? false);
$podeGerenciar = (bool) ($podeGerenciar ?? $admin);
$propostas = $propostas ?? [];
$podeRegistrar = (bool) ($podeRegistrar ?? false);
$errors = $errors ?? [];
$valores = $valores ?? [
    'descricao' => '',
    'condicao_pagamento' => '',
    'valor' => '',
    'itens' => [['descricao' => '', 'quantidade' => '1', 'valor_unitario' => '']],
    'desconto_percentual' => '0',
    'custo_estimado' => '',
];
$propsUrl = $propsUrl ?? url('/funil/negocios/' . $negocioId . '/propostas');
$destaqueId = (int) ($destaqueId ?? 0);
$erro = static fn (string $campo): string => error_for($errors, $campo);
$itensForm = $valores['itens'] !== [] ? $valores['itens'] : [['descricao' => '', 'quantidade' => '1', 'valor_unitario' => '']];
$total = count($propostas);
?>
<link rel="stylesheet" href="<?= e(asset('css/deal-proposals.css')) ?>">

<section
    class="deal-proposals"
    id="proposta"
    aria-labelledby="deal-proposals-title"
    data-proposals-url="<?= e($propsUrl) ?>"
    data-proposal-admin="<?= $admin ? '1' : '0' ?>"
>
    <div class="deal-proposals__head">
        <div class="deal-proposals__heading">
            <h2 class="deal-proposals__title" id="deal-proposals-title">Proposta</h2>
            <?php if ($podeGerenciar): ?>
                <p class="deal-proposals__subtitle">
                    <?= e($total === 1 ? '1 versão registrada' : $total . ' versões registradas') ?>
                </p>
            <?php else: ?>
                <p class="deal-proposals__subtitle">Acompanhe as versões e solicite aprovação ao administrador.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($podeGerenciar && $podeRegistrar): ?>
        <form
            class="deal-proposals__form"
            method="post"
            action="<?= e($propsUrl) ?>"
            data-proposal-form
        >
            <?= csrf_field() ?>

            <div class="deal-proposals__section-head">
                <h3 class="deal-proposals__form-title">Itens do orçamento</h3>
                <span class="deal-proposals__tag">Visível ao cliente</span>
            </div>
            <p class="deal-proposals__form-hint">Os itens são montados aqui. O total da proposta é calculado a partir deles.</p>

            <div class="deal-proposals__table-wrap">
                <table class="deal-proposals__table">
                    <caption class="sr-only">Itens da nova proposta</caption>
                    <thead>
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col" class="deal-proposals__col-qty">Qtd</th>
                            <th scope="col" class="deal-proposals__col-money">Valor unit.</th>
                            <th scope="col" class="deal-proposals__col-total">Total</th>
                            <th scope="col"><span class="sr-only">Remover</span></th>
                        </tr>
                    </thead>
                    <tbody data-proposal-items>
                        <?php foreach ($itensForm as $indice => $item): ?>
                            <tr data-proposal-item>
                                <td>
                                    <input
                                        type="text"
                                        name="itens[<?= e((string) $indice) ?>][descricao]"
                                        value="<?= e((string) ($item['descricao'] ?? '')) ?>"
                                        maxlength="255"
                                        placeholder="Mão de obra"
                                        aria-label="Descrição do item <?= e((string) ($indice + 1)) ?>"
                                        data-proposal-item-field
                                        required
                                    >
                                </td>
                                <td>
                                    <input
                                        class="deal-proposals__input-qty"
                                        type="text"
                                        name="itens[<?= e((string) $indice) ?>][quantidade]"
                                        value="<?= e((string) ($item['quantidade'] ?? '1')) ?>"
                                        inputmode="decimal"
                                        aria-label="Quantidade do item <?= e((string) ($indice + 1)) ?>"
                                        data-proposal-item-qty
                                    >
                                </td>
                                <td>
                                    <div class="deal-proposals__money deal-proposals__money--table">
                                        <span class="deal-proposals__money-prefix" aria-hidden="true">R$</span>
                                        <input
                                            type="text"
                                            name="itens[<?= e((string) $indice) ?>][valor_unitario]"
                                            value="<?= e((string) ($item['valor_unitario'] ?? '')) ?>"
                                            inputmode="decimal"
                                            autocomplete="off"
                                            placeholder="0,00"
                                            aria-label="Valor unitário do item <?= e((string) ($indice + 1)) ?>"
                                            data-proposal-money
                                            data-proposal-item-value
                                        >
                                    </div>
                                </td>
                                <td class="deal-proposals__item-total" data-proposal-item-total>R$ 0,00</td>
                                <td>
                                    <button
                                        class="deal-proposals__remove-item"
                                        type="button"
                                        data-proposal-item-remove
                                        aria-label="Remover item <?= e((string) ($indice + 1)) ?>"
                                        title="Remover item"
                                    ><img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="10" height="10"></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="deal-proposals__item-actions">
                <button class="deal-proposals__ghost-btn" type="button" data-proposal-item-add>+ Adicionar item</button>
            </div>

            <p class="deal-proposals__error" role="alert" data-proposal-error="itens"<?= $erro('itens') === '' ? ' hidden' : '' ?>><?= e($erro('itens')) ?></p>

            <dl class="deal-proposals__summary">
                <div>
                    <dt>Subtotal</dt>
                    <dd data-proposal-subtotal>R$ 0,00</dd>
                </div>
                <div>
                    <dt><label for="proposta-desconto">Desconto</label></dt>
                    <dd>
                        <div class="deal-proposals__percent">
                            <input
                                id="proposta-desconto"
                                type="text"
                                name="desconto_percentual"
                                value="<?= e((string) $valores['desconto_percentual']) ?>"
                                inputmode="decimal"
                                maxlength="6"
                                aria-label="Desconto em percentual"
                                data-proposal-discount
                            >
                            <span aria-hidden="true">%</span>
                        </div>
                    </dd>
                </div>
                <div class="deal-proposals__summary-total">
                    <dt>Total da proposta</dt>
                    <dd data-proposal-total>R$ 0,00</dd>
                </div>
            </dl>

            <div class="deal-proposals__section-head deal-proposals__section-head--internal">
                <h3 class="deal-proposals__form-title">Controle interno</h3>
                <span class="deal-proposals__tag deal-proposals__tag--internal">Não vai para o cliente</span>
            </div>

            <dl class="deal-proposals__summary deal-proposals__summary--internal">
                <div>
                    <dt><label for="proposta-custo">Custo estimado</label></dt>
                    <dd>
                        <div class="deal-proposals__money deal-proposals__money--inline">
                            <span class="deal-proposals__money-prefix" aria-hidden="true">R$</span>
                            <input
                                id="proposta-custo"
                                type="text"
                                name="custo_estimado"
                                value="<?= e((string) $valores['custo_estimado']) ?>"
                                inputmode="decimal"
                                autocomplete="off"
                                placeholder="0,00"
                                data-proposal-money
                                data-proposal-cost
                            >
                        </div>
                    </dd>
                </div>
                <div>
                    <dt>Margem estimada</dt>
                    <dd>
                        <span data-proposal-margin>—</span>
                        <span class="deal-proposals__margin-warning" data-proposal-margin-warning hidden>Margem baixa</span>
                    </dd>
                </div>
            </dl>
            <p class="deal-proposals__error" role="alert" data-proposal-error="custo_estimado"<?= $erro('custo_estimado') === '' ? ' hidden' : '' ?>><?= e($erro('custo_estimado')) ?></p>
            <p class="deal-proposals__error" role="alert" data-proposal-error="desconto_percentual"<?= $erro('desconto_percentual') === '' ? ' hidden' : '' ?>><?= e($erro('desconto_percentual')) ?></p>

            <div class="deal-proposals__grid deal-proposals__grid--single">
                <div class="deal-proposals__field">
                    <label for="proposta-condicao">Condição de pagamento <span>(opcional)</span></label>
                    <input
                        id="proposta-condicao"
                        name="condicao_pagamento"
                        type="text"
                        maxlength="160"
                        value="<?= e((string) $valores['condicao_pagamento']) ?>"
                        placeholder="Ex.: 50% na aprovação e 50% na entrega"
                        aria-describedby="proposta-condicao-error"
                        data-proposal-field="condicao_pagamento"
                    >
                    <p class="deal-proposals__error" id="proposta-condicao-error" role="alert" data-proposal-error="condicao_pagamento"<?= $erro('condicao_pagamento') === '' ? ' hidden' : '' ?>><?= e($erro('condicao_pagamento')) ?></p>
                </div>
            </div>

            <p class="deal-proposals__feedback" role="alert" data-proposal-feedback hidden></p>

            <div class="deal-proposals__form-actions">
                <button class="deal-proposals__submit" type="submit" data-proposal-submit>Registrar proposta</button>
            </div>
        </form>
    <?php elseif ($podeGerenciar): ?>
        <div class="deal-proposals__terminal" role="status">
            <span class="deal-proposals__terminal-icon" aria-hidden="true">!</span>
            <div>
                <p class="deal-proposals__terminal-title">Negócio fechado</p>
                <p class="deal-proposals__terminal-text">Negócios fechados não recebem novas propostas.</p>
            </div>
        </div>
    <?php endif; ?>

    <div class="deal-proposals__list-head">
        <h3 class="deal-proposals__list-title">Histórico de propostas</h3>
    </div>

    <div class="deal-proposals__success" role="status" data-proposal-success hidden></div>

    <?php if ($propostas === []): ?>
        <p class="deal-proposals__empty">Nenhuma proposta registrada.</p>
    <?php else: ?>
        <ol class="deal-proposals__list" aria-label="Propostas registradas">
            <?php foreach ($propostas as $proposta): ?>
                <?php
                $destacada = $destaqueId === $proposta->id;
                $aprovacaoUrl = $propsUrl . '/' . $proposta->id . '/aprovacao/solicitar';
                ?>
                <li
                    class="deal-proposal<?= $destacada ? ' is-highlighted' : '' ?>"
                    id="proposta-<?= e((string) $proposta->id) ?>"
                    <?= $destacada ? 'data-proposal-highlight' : '' ?>
                >
                    <header class="deal-proposal__head">
                        <div class="deal-proposal__value-wrap">
                            <p class="deal-proposal__version">Versão #<?= e((string) $proposta->id) ?></p>
                            <?php if ($proposta->statusAprovacao !== null): ?>
                                <span class="deal-proposal__status deal-proposal__status--<?= e((string) $proposta->statusAprovacao) ?>">
                                    <?= e($proposta->aprovacaoLabel()) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <time
                            class="deal-proposal__date"
                            datetime="<?= e($proposta->criadoEm?->format('c') ?? '') ?>"
                        ><?= e(datetime_br($proposta->criadoEm?->format('Y-m-d H:i:s'))) ?></time>
                    </header>

                    <?php if ($proposta->itens !== []): ?>
                        <div class="deal-proposals__table-wrap deal-proposals__table-wrap--history">
                            <table class="deal-proposals__table deal-proposals__table--history">
                                <caption class="sr-only">Itens da proposta <?= e((string) $proposta->id) ?></caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Item</th>
                                        <th scope="col" class="deal-proposals__col-qty">Qtd</th>
                                        <?php if ($podeGerenciar): ?>
                                            <th scope="col" class="deal-proposals__col-money">Valor unit.</th>
                                            <th scope="col" class="deal-proposals__col-total">Total</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($proposta->itens as $item): ?>
                                        <?php if (!$item instanceof PropostaItem) {
                                            continue;
                                        } ?>
                                        <tr>
                                            <td><?= e($item->descricao) ?></td>
                                            <td><?= e($item->quantidadeFormatada()) ?></td>
                                            <?php if ($podeGerenciar): ?>
                                                <td><?= e($item->valorUnitarioFormatado()) ?></td>
                                                <td><?= e($item->totalFormatado()) ?></td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($podeGerenciar): ?>
                            <dl class="deal-proposals__summary deal-proposals__summary--history">
                                <div>
                                    <dt>Subtotal</dt>
                                    <dd><?= e($proposta->subtotalFormatado()) ?></dd>
                                </div>
                                <?php if ($proposta->descontoPercentual > 0): ?>
                                    <div>
                                        <dt>Desconto</dt>
                                        <dd><?= e(number_format($proposta->descontoPercentual, 0, ',', '.')) ?>% · <?= e($proposta->descontoFormatado()) ?></dd>
                                    </div>
                                <?php endif; ?>
                                <div class="deal-proposals__summary-total">
                                    <dt>Total da proposta</dt>
                                    <dd><?= e($proposta->totalFormatado()) ?></dd>
                                </div>
                            </dl>

                            <?php if ($proposta->custoCentavos !== null): ?>
                                <dl class="deal-proposals__summary deal-proposals__summary--history deal-proposals__summary--internal">
                                    <div>
                                        <dt>Custo estimado</dt>
                                        <dd><?= e($proposta->custoFormatado()) ?></dd>
                                    </div>
                                    <div>
                                        <dt>Margem estimada</dt>
                                        <dd><?= e($proposta->margemFormatada()) ?></dd>
                                    </div>
                                </dl>
                            <?php endif; ?>
                        <?php else: ?>
                            <p class="deal-proposal__value deal-proposal__value--restricted">Valores restritos ao administrador</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="deal-proposal__description"><?= nl2br(e($proposta->descricao)) ?></p>

                        <?php if ($podeGerenciar): ?>
                            <p class="deal-proposal__value"><?= e($proposta->valorFormatado()) ?></p>
                        <?php else: ?>
                            <p class="deal-proposal__value deal-proposal__value--restricted">Valor restrito ao administrador</p>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($proposta->condicaoPagamento !== null): ?>
                        <p class="deal-proposal__condition">
                            <span class="deal-proposal__label">Condição de pagamento:</span>
                            <?= e($proposta->condicaoPagamento) ?>
                        </p>
                    <?php endif; ?>

                    <?php if ($proposta->aprovacaoSolicitadaEm !== null): ?>
                        <div class="deal-proposal__approval">
                            <p class="deal-proposal__approval-line">
                                <strong>Solicitação:</strong>
                                <?= e($proposta->solicitanteCompleto()) ?>
                                · <?= e(datetime_br($proposta->aprovacaoSolicitadaEm->format('Y-m-d H:i:s'))) ?>
                            </p>

                            <?php if ($proposta->aprovacaoDecididaEm !== null): ?>
                                <p class="deal-proposal__approval-line">
                                    <strong>Decisão:</strong>
                                    <?= e($proposta->decisorCompleto()) ?>
                                    · <?= e(datetime_br($proposta->aprovacaoDecididaEm->format('Y-m-d H:i:s'))) ?>
                                </p>
                            <?php endif; ?>

                            <?php if ($proposta->aprovacaoMotivo !== null): ?>
                                <p class="deal-proposal__approval-reason">
                                    <strong>Motivo:</strong> <?= e($proposta->aprovacaoMotivo) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <footer class="deal-proposal__foot">
                        <span>Registrada por <?= e($proposta->autorCompleto()) ?></span>

                        <?php if (!$admin): ?>
                            <?php if ($proposta->podeSolicitarAprovacao()): ?>
                                <form
                                    class="deal-proposal__approval-form"
                                    method="post"
                                    action="<?= e($aprovacaoUrl) ?>"
                                    data-proposal-approval-form
                                >
                                    <?= csrf_field() ?>
                                    <button class="deal-proposal__approval-button" type="submit">
                                        Solicitar aprovação
                                    </button>
                                </form>
                            <?php elseif ($proposta->aprovacaoPendente()): ?>
                                <span class="deal-proposal__approval-note">Aguardando o administrador.</span>
                            <?php elseif ($proposta->aprovacaoAprovada()): ?>
                                <span class="deal-proposal__approval-note deal-proposal__approval-note--ok">Aprovação concluída.</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </footer>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>
