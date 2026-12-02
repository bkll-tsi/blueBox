<?php

declare(strict_types=1);

/**
 * Timeline imutável do negócio.
 *
 * Em `fragmento`, imprime apenas os <li> da página para o "Carregar mais".
 * A descrição é sempre escapada e `dados_json` nunca é renderizado.
 *
 * @var array<int, \App\Models\HistoricoNegocio> $historicoItens
 * @var int $historicoPagina
 * @var bool $historicoTemMais
 * @var string $historicoUrl
 * @var string $historicoModo
 */

$hojeHistorico = new DateTimeImmutable('today');
$rotuloQuando = static function (?DateTimeImmutable $data) use ($hojeHistorico): string {
    if ($data === null) {
        return '—';
    }

    $dia = $data->setTime(0, 0, 0);
    $dias = (int) $dia->diff($hojeHistorico)->format('%a');

    if ($dia > $hojeHistorico) {
        return $dia->format('d/m/Y');
    }

    if ($dias === 0) {
        return 'Hoje';
    }

    if ($dias === 1) {
        return 'Ontem';
    }

    if ($dias <= 6) {
        return $dias . ' dias atrás';
    }

    if ($dias <= 13) {
        return 'Semana passada';
    }

    return $dia->format('d/m/Y');
};

ob_start();

foreach ($historicoItens as $item):
    $dataHora = $item->criadoEm?->format('Y-m-d H:i:s');
    $quando = $rotuloQuando($item->criadoEm);
    ?>
    <li class="deal-activity" data-history-item>
        <span class="deal-activity__dot deal-activity__dot--<?= e($item->tipoTom()) ?>" aria-hidden="true"></span>
        <div class="deal-activity__body">
            <p class="deal-activity__line">
                <strong><?= e($item->tipoLabel()) ?></strong>
                <span aria-hidden="true">·</span>
                <span><?= e($item->descricao) ?></span>
            </p>
            <p class="deal-activity__meta">
                <span><?= e($item->autor()) ?></span>
                <span aria-hidden="true">·</span>
                <time datetime="<?= e($item->criadoEm?->format('c') ?? '') ?>" title="<?= e(datetime_br($dataHora)) ?>"><?= e($quando) ?></time>
            </p>
        </div>
    </li>
<?php endforeach;

$itensHtml = (string) ob_get_clean();

if ($historicoModo === 'fragmento') {
    echo $itensHtml;
    return;
}

$proximaPagina = $historicoPagina + 1;
?>
<section class="deal-history" data-history>
    <div class="deal-history__head">
        <h2 class="deal-section__title">Histórico e atividade</h2>
    </div>

    <?php if ($historicoItens === []): ?>
        <p class="deal-empty">Nenhum evento registrado neste negócio.</p>
    <?php else: ?>
        <ol class="deal-activity-list" data-history-list>
            <?= $itensHtml ?>
        </ol>
    <?php endif; ?>

    <div class="deal-history__more" data-history-more <?= $historicoTemMais ? '' : 'hidden' ?>>
        <a
            class="btn btn--ghost"
            href="<?= e($historicoUrl . '?pagina=' . $proximaPagina) ?>"
            data-history-next
            data-pagina="<?= e((string) $proximaPagina) ?>"
        >Carregar mais</a>
    </div>
</section>
