<?php

declare(strict_types=1);

use App\Models\Enums\EtapaNegocio;

/**
 * Detalhe do negócio — shell com 6 abas (TASK-12).
 *
 * Layout alinhado ao frame "03 · Detalhe do negócio (modal)" do Figma.
 *
 * @var \App\DTO\DealDetail $detail
 * @var \App\Models\Negocio $negocio
 * @var bool $admin
 * @var bool $modal
 * @var string $abaAtiva
 * @var array<int, array{key:string,label:string,url:string}> $abas
 * @var array<string, string> $asyncUrls
 * @var array<string, string> $asyncFallbacks
 * @var bool $podeEditar
 * @var bool $podeMover
 * @var string $moverUrl
 * @var string $editarUrl
 * @var string $voltarUrl
 * @var array<int, \App\Models\HistoricoNegocio> $historicoItens
 * @var int $historicoPagina
 * @var bool $historicoTemMais
 * @var string $historicoUrl
 * @var string $historicoModo
 * @var string|null $tasksUrl
 * @var string|null $actionsUrl
 * @var int|null $valorPonderadoCentavos
 * @var int $probabilidadeEtapa
 */

$neg = $detail->negocio;

$valorCompacto = static function (?int $centavos): string {
    if ($centavos === null) {
        return 'Sem valor';
    }

    $inteiro = intdiv($centavos, 100);
    $resto = $centavos % 100;
    $texto = 'R$' . number_format($inteiro, 0, ',', '.');

    return $resto > 0 ? $texto . ',' . str_pad((string) $resto, 2, '0', STR_PAD_LEFT) : $texto;
};

$valorHeader = $admin ? $valorCompacto($neg->valorCentavos) : null;
$valorPonderado = $admin && $neg->valorCentavos !== null
    ? $valorCompacto($valorPonderadoCentavos)
    : null;

$clientePartes = preg_split('/\s+/u', $neg->clienteNome) ?: [];
$clienteIniciais = mb_strtoupper(
    (isset($clientePartes[0]) ? mb_substr($clientePartes[0], 0, 1, 'UTF-8') : '')
    . (isset($clientePartes[1]) ? mb_substr($clientePartes[1], 0, 1, 'UTF-8') : ''),
    'UTF-8'
);
$clienteIniciais = $clienteIniciais !== '' ? $clienteIniciais : '?';

$hoje = new DateTimeImmutable('today');
$tarefa = $detail->proximaTarefa;
$metaAcao = 'sem próxima ação';
$sugestao = 'Sugestão: Agende a próxima ação para manter o negócio em movimento.';

if ($tarefa !== null) {
    $prazo = $tarefa['prazo'];

    if ($prazo instanceof DateTimeImmutable) {
        $prazoDia = $prazo->setTime(0, 0, 0);

        if ($prazoDia < $hoje) {
            $diasAtraso = max(1, (int) $prazoDia->diff($hoje)->format('%a'));
            $rotuloAtraso = $diasAtraso === 1 ? '1 dia' : $diasAtraso . ' dias';
            $metaAcao = 'próxima ação atrasada há ' . $rotuloAtraso;
            $sugestao = 'Sugestão: A ação "' . $tarefa['titulo'] . '" está atrasada. Faça hoje para retomar o contato.';
        } else {
            $metaAcao = 'próxima ação em ' . $prazoDia->format('d/m/Y');
            $sugestao = 'Sugestão: A ação "' . $tarefa['titulo'] . '" está agendada. Mantenha o follow-up até o prazo.';
        }
    } else {
        $metaAcao = 'próxima ação sem prazo';
        $sugestao = 'Sugestão: Defina um prazo para a ação "' . $tarefa['titulo'] . '".';
    }
} elseif ($neg->atrasado) {
    $sugestao = 'Sugestão: A previsão de fechamento passou. Reative o contato para atualizar o negócio.';
}

$diasEtapa = $neg->diasEtapa === 1 ? '1 dia' : $neg->diasEtapa . ' dias';
$metaSaude = 'Saúde do negócio · ' . $diasEtapa . ' na etapa · ' . $metaAcao;
$etapas = EtapaNegocio::cases();
$etapaIndice = array_search($neg->etapa, EtapaNegocio::valores(), true);
$etapaIndice = $etapaIndice === false ? 0 : (int) $etapaIndice;
?>
<link rel="stylesheet" href="<?= e(asset('css/deal-detail.css')) ?>">

<div
    class="deal-detail<?= $modal ? ' deal-detail--modal' : '' ?>"
    data-deal-detail
    data-deal-id="<?= e((string) $neg->id) ?>"
    data-aba-ativa="<?= e($abaAtiva) ?>"
    data-modal="<?= $modal ? '1' : '0' ?>"
>
    <div class="deal-detail__surface" role="<?= $modal ? 'dialog' : 'article' ?>" aria-modal="<?= $modal ? 'true' : 'false' ?>" aria-labelledby="deal-title">
        <header class="deal-header">
            <div class="deal-header__ident">
                <span class="deal-header__avatar" aria-hidden="true"><?= e($clienteIniciais) ?></span>
                <div class="deal-header__name">
                    <h1 class="deal-header__title" id="deal-title"><?= e($neg->clienteNome) ?></h1>
                    <p class="deal-header__subtitle"><?= e($neg->titulo) ?></p>
                </div>
            </div>

            <div class="deal-header__actions">
                <?php if ($admin): ?>
                    <div class="deal-header__value">
                        <p class="deal-header__amount"><?= e((string) $valorHeader) ?></p>
                        <?php if ($valorPonderado !== null): ?>
                            <p class="deal-header__weighted">Ponderado: <?= e($valorPonderado) ?> (<?= e((string) $probabilidadeEtapa) ?>%)</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($podeEditar): ?>
                    <a class="deal-header__edit" href="<?= e($editarUrl) ?>" data-deal-edit>Editar</a>
                <?php endif; ?>

                <a class="deal-close" href="<?= e($voltarUrl) ?>" data-deal-close aria-label="Fechar detalhe">
                    <img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="16" height="16">
                </a>
            </div>
        </header>

        <div class="deal-divider" aria-hidden="true"></div>

        <div class="deal-health-wrap">
            <section
                class="deal-health deal-health--<?= e($detail->saudeTom) ?>"
                aria-label="Saúde do negócio: <?= e($detail->saudeLabel) ?>, <?= e((string) $detail->score) ?> de 100. <?= e($metaSaude) ?>"
            >
                <span class="deal-health__accent" aria-hidden="true"></span>
                <div class="deal-health__inner">
                    <span class="deal-health__score" aria-hidden="true"><?= e((string) $detail->score) ?></span>
                    <div class="deal-health__text">
                        <p class="deal-health__label">
                            <span class="deal-health__dot" aria-hidden="true"></span>
                            <?= e($detail->saudeLabel) ?>
                        </p>
                        <p class="deal-health__meta"><?= e($metaSaude) ?></p>
                        <p class="deal-health__suggestion"><?= e($sugestao) ?></p>
                    </div>
                </div>
            </section>
        </div>

        <?php $podeMoverEtapa = $podeMover && $neg->status === 'aberto'; ?>
        <ol class="deal-steps" aria-label="Etapas do negócio">
            <?php foreach ($etapas as $indice => $etapa): ?>
                <?php
                $estado = $indice < $etapaIndice ? 'is-past' : ($indice === $etapaIndice ? 'is-current' : 'is-future');
                $atual = $indice === $etapaIndice;
                ?>
                <li
                    class="deal-step <?= $estado ?><?= $podeMoverEtapa ? ' is-clickable' : '' ?>"
                    data-deal-step="<?= e($etapa->value) ?>"
                    <?= $atual ? 'aria-current="step"' : '' ?>
                >
                    <?php if ($podeMoverEtapa): ?>
                        <form
                            class="deal-step__form"
                            method="post"
                            action="<?= e($moverUrl) ?>"
                            data-deal-stage-form
                        >
                            <?= csrf_field() ?>
                            <input type="hidden" name="etapa" value="<?= e($etapa->value) ?>">
                            <button
                                class="deal-step__button"
                                type="submit"
                                data-deal-stage-button
                                <?= $atual ? 'disabled' : '' ?>
                            ><?= e($etapa->label()) ?></button>
                        </form>
                    <?php else: ?>
                        <span class="deal-step__label"><?= e($etapa->label()) ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>

        <p class="deal-steps__feedback" data-deal-stage-feedback role="alert" aria-live="polite" hidden></p>

        <nav class="deal-tabs" role="tablist" aria-label="Seções do negócio">
            <?php foreach ($abas as $aba): ?>
                <?php $ativa = $aba['key'] === $abaAtiva; ?>
                <a
                    class="deal-tab<?= $ativa ? ' is-active' : '' ?>"
                    id="deal-tab-<?= e($aba['key']) ?>"
                    role="tab"
                    href="<?= e($aba['url']) ?>"
                    aria-selected="<?= $ativa ? 'true' : 'false' ?>"
                    aria-controls="deal-panel-<?= e($aba['key']) ?>"
                    tabindex="<?= $ativa ? '0' : '-1' ?>"
                    data-deal-tab="<?= e($aba['key']) ?>"
                    data-panel="deal-panel-<?= e($aba['key']) ?>"
                ><?= e($aba['label']) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="deal-body">
            <section
                class="deal-panel"
                id="deal-panel-resumo"
                role="tabpanel"
                aria-labelledby="deal-tab-resumo"
                tabindex="0"
                data-deal-panel="resumo"
                <?= $abaAtiva === 'resumo' ? '' : 'hidden' ?>
            >
                <?php require BASE_PATH . '/frontend/components/deal/tabs/resumo.php'; ?>
            </section>

            <?php
            $abasAsync = [
                'whatsapp' => 'WhatsApp',
                'proposta' => 'Proposta',
                'pessoas' => 'Pessoas',
                'documentos' => 'Documentos',
            ];
            ?>
            <?php foreach ($abasAsync as $chave => $rotulo): ?>
                <section
                    class="deal-panel"
                    id="deal-panel-<?= e($chave) ?>"
                    role="tabpanel"
                    aria-labelledby="deal-tab-<?= e($chave) ?>"
                    tabindex="0"
                    data-deal-panel="<?= e($chave) ?>"
                    data-async-url="<?= e($asyncUrls[$chave] ?? '') ?>"
                    <?= isset($asyncFallbacks[$chave]) && $asyncFallbacks[$chave] !== ($asyncUrls[$chave] ?? '')
                        ? 'data-async-fallback="' . e($asyncFallbacks[$chave]) . '"'
                        : '' ?>
                    <?= $abaAtiva === $chave ? '' : 'hidden' ?>
                >
                    <div class="deal-async-placeholder" data-async-placeholder>
                        <p class="deal-empty">Este recurso ainda não está disponível.</p>
                    </div>
                </section>
            <?php endforeach; ?>

            <section
                class="deal-panel"
                id="deal-panel-historico"
                role="tabpanel"
                aria-labelledby="deal-tab-historico"
                tabindex="0"
                data-deal-panel="historico"
                <?= $abaAtiva === 'historico' ? '' : 'hidden' ?>
            >
                <?php require BASE_PATH . '/frontend/components/deal/tabs/historico.php'; ?>
            </section>
        </div>

        <?php if ($actionsUrl !== null): ?>
            <div class="deal-footer deal-footer--outcome" hidden>
                <div
                    class="deal-slot deal-actions-fixed"
                    id="deal-actions"
                    data-deal-slot="actions"
                    data-url="<?= e($actionsUrl) ?>"
                    aria-live="polite"
                ></div>
            </div>
        <?php endif; ?>
    </div>
</div>
