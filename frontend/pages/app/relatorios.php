<?php

declare(strict_types=1);

use App\Support\Chart;
use App\Support\Money;

/**
 * Relatórios e indicadores (TASK-21).
 *
 * A tela é server-side: filtros por GET, gráficos SVG e tabelas alternativas.
 * O colaborador recebe apenas a visão operacional dos próprios negócios, sem
 * qualquer chave ou rótulo financeiro.
 *
 * @var \App\Models\Usuario $usuario
 * @var \App\DTO\ReportData $report
 * @var array{periodo:string,ano:int,mes:int,trimestre:int,semestre:int,de:string,ate:string,responsavel_id:?int,cliente_id:?int,origem:?string,personalizado:bool,label:string} $filtros
 * @var array<string, string> $errors
 * @var array{responsaveis:array<int,array{value:string,label:string}>,clientes:array<int,array{value:string,label:string}>,origens:array<int,array{value:string,label:string}>,anos:array<int,int>,periodos:array<int,array{value:string,label:string}>,meses:array<int,array{value:string,label:string}>,trimestres:array<int,array{value:string,label:string}>,semestres:array<int,array{value:string,label:string}>} $opcoes
 */

$admin = $report->admin;
$tituloPagina = $admin ? 'Relatórios' : 'Meus indicadores';
$subtituloPagina = $admin
    ? 'Acompanhe faturamento, conversão, previsão e a evolução do funil no período selecionado.'
    : 'Acompanhe seus negócios, tempo de resposta e serviços. Indicadores operacionais dos seus próprios negócios.';

$formatarMoeda = static fn (?int $centavos): string => $centavos === null ? '—' : Money::format($centavos);
$formatarPercentual = static fn (?float $valor): string => $valor === null
    ? '—'
    : number_format($valor, 1, ',', '.') . '%';
$formatarMedia = static fn (?float $valor, string $sufixo = ''): string => $valor === null
    ? '—'
    : number_format($valor, 1, ',', '.') . $sufixo;

$renderKpi = static function (array $kpi): void {
    $label = (string) $kpi['label'];
    $value = (string) $kpi['value'];
    $icon = (string) $kpi['icon'];
    $hint = is_string($kpi['hint'] ?? null) ? $kpi['hint'] : null;
    $href = is_string($kpi['href'] ?? null) ? $kpi['href'] : null;
    $trend = null;

    require BASE_PATH . '/frontend/components/ui/kpi-card.php';
};

$renderEmpty = static function (
    string $title,
    string $description,
    string $icon,
    ?string $ctaLabel = null,
    ?string $ctaUrl = null,
    ?string $ctaHint = null
): void {
    require BASE_PATH . '/frontend/components/ui/empty-state.php';
};

$emptyChart = static function (): string {
    ob_start();
    $title = 'Sem dados no período.';
    $description = 'Ajuste o período ou os filtros para ver outros resultados.';
    $icon = 'chart';
    $ctaLabel = null;
    $ctaUrl = null;
    $ctaHint = null;
    require BASE_PATH . '/frontend/components/ui/empty-state.php';

    return (string) ob_get_clean();
};

$renderChartPanel = static function (
    string $id,
    string $title,
    string $hint,
    string $chartHtml,
    array $legend,
    string $tableCaption,
    array $tableHeaders,
    array $tableRows,
    string $class = ''
): void {
    ?>
    <section class="panel-card report-panel <?= e($class) ?>" aria-labelledby="<?= e($id) ?>-title">
        <div class="section-head report-panel__head">
            <h2 class="section-title" id="<?= e($id) ?>-title"><?= e($title) ?></h2>
            <span class="section-hint"><?= e($hint) ?></span>
        </div>

        <div class="report-panel__chart">
            <?= $chartHtml ?>
        </div>

        <?php if ($legend !== []): ?>
            <ul class="report-legend" aria-label="Legenda de <?= e($title) ?>">
                <?php foreach ($legend as $item): ?>
                    <li class="report-legend__item">
                        <span class="report-legend__swatch" style="--legend-color: <?= e((string) $item['color']) ?>" aria-hidden="true"></span>
                        <span><?= e((string) $item['label']) ?></span>
                        <?php if (isset($item['value']) && $item['value'] !== ''): ?>
                            <strong><?= e((string) $item['value']) ?></strong>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($tableRows !== []): ?>
            <details class="report-data-table">
                <summary>Ver dados em tabela</summary>
                <div class="report-table-wrap">
                    <table class="report-table">
                        <caption><?= e($tableCaption) ?></caption>
                        <thead>
                            <tr>
                                <?php foreach ($tableHeaders as $header): ?>
                                    <th scope="col"><?= e((string) $header) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tableRows as $row): ?>
                                <tr>
                                    <?php foreach ($row as $cell): ?>
                                        <td><?= e((string) $cell) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        <?php endif; ?>
    </section>
    <?php
};

$erro = static fn (string $campo): string => error_for($errors, $campo);
$mensagens = array_values(array_unique(array_filter($errors, static fn (string $mensagem): bool => $mensagem !== '')));

// Cores dos gráficos alinhadas aos tokens do style guide (app.css).
$paletaGraficos = [
    'primary' => '#4E55B9',
    'info' => '#2F6FEB',
    'success' => '#16855B',
    'warning' => '#B7791F',
    'danger' => '#C0392B',
    'muted' => '#6B7099',
    'purple' => '#4B0090',
    'amber' => '#FCAE0D',
];
$coresEtapas = [
    $paletaGraficos['primary'],
    $paletaGraficos['info'],
    $paletaGraficos['success'],
    $paletaGraficos['warning'],
    $paletaGraficos['danger'],
    $paletaGraficos['muted'],
];
$rotulosCurtosEtapa = [
    'prospeccao' => 'Prospecção',
    'qualificacao' => 'Qualificação',
    'envio_proposta' => 'Proposta',
    'reuniao_agendada' => 'Reunião',
    'negociacao' => 'Negociação',
    'fechamento' => 'Fechamento',
];

// Dados do gráfico de etapas.
$etapasChart = [];
$etapasRows = [];
$legendaEtapas = [];
$totalEtapas = 0;
$etapaIndice = 0;

foreach ($report->etapas as $etapa) {
    $totalEtapas += $etapa['total'];
    $corEtapa = $coresEtapas[$etapaIndice % count($coresEtapas)];
    $etapasChart[] = [
        'label' => $etapa['label'],
        'value' => $etapa['total'],
        'value_label' => (string) $etapa['total'],
        'color' => $corEtapa,
    ];
    $legendaEtapas[] = [
        'color' => $corEtapa,
        'label' => $rotulosCurtosEtapa[$etapa['etapa']] ?? $etapa['label'],
        'value' => (string) $etapa['total'],
    ];
    $etapasRows[] = [$etapa['label'], (string) $etapa['total']];
    $etapaIndice++;
}

$chartEtapas = $totalEtapas > 0
    ? Chart::donut($etapasChart, [
        'id' => 'report-chart-etapas',
        'title' => 'Negócios abertos por etapa',
        'desc' => 'Distribuição dos negócios abertos por etapa do funil no período.',
        'width' => 280,
        'height' => 230,
    ])
    : $emptyChart();

// Dados do gráfico de evolução (12 meses).
$evolucaoLabels = [];
$evolucaoCriados = [];
$evolucaoGanhos = [];
$evolucaoPerdidos = [];
$evolucaoRows = [];
$totalEvolucao = 0;

foreach ($report->evolucao as $mes) {
    $evolucaoLabels[] = $mes['label'];
    $evolucaoCriados[] = $mes['criados'];
    $evolucaoGanhos[] = $mes['ganhos'];
    $evolucaoPerdidos[] = $mes['perdidos'];
    $totalEvolucao += $mes['criados'] + $mes['ganhos'] + $mes['perdidos'];
    $evolucaoRows[] = [
        $mes['label'],
        (string) $mes['criados'],
        (string) $mes['ganhos'],
        (string) $mes['perdidos'],
    ];
}

$chartEvolucao = $totalEvolucao > 0
    ? Chart::line([
        'labels' => $evolucaoLabels,
        'series' => [
            ['label' => 'Criados', 'color' => $paletaGraficos['primary'], 'values' => $evolucaoCriados],
            ['label' => 'Ganhos', 'color' => $paletaGraficos['info'], 'values' => $evolucaoGanhos],
            ['label' => 'Perdidos', 'color' => $paletaGraficos['danger'], 'values' => $evolucaoPerdidos],
        ],
    ], [
        'id' => 'report-chart-evolucao',
        'title' => 'Evolução do funil nos últimos 12 meses',
        'desc' => 'Quantidade de negócios criados, ganhos e perdidos em cada um dos últimos 12 meses.',
        'width' => 640,
        'height' => 310,
    ])
    : $emptyChart();

$legendaEvolucao = [
    ['color' => $paletaGraficos['primary'], 'label' => 'Criados'],
    ['color' => $paletaGraficos['info'], 'label' => 'Ganhos'],
    ['color' => $paletaGraficos['danger'], 'label' => 'Perdidos'],
];

// Comparativo entre meses (somente admin).
$comparativoPorMes = [];
$comparativoRows = [];
$totalComparativo = 0;
$chartComparativo = '';
$legendaComparativo = [];

if ($admin) {
    foreach ($report->comparativo as $linha) {
        $comparativoPorMes[$linha['mes']] = $linha['faturamento_centavos'];
        $totalComparativo += $linha['faturamento_centavos'];
    }

    $mesesRotulos = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
    $valoresComparativo = [];
    $valoresFormatados = [];

    for ($mesNumero = 1; $mesNumero <= 12; $mesNumero++) {
        $valor = (int) ($comparativoPorMes[$mesNumero] ?? 0);
        $valoresComparativo[] = $valor;
        $valoresFormatados[] = Money::format($valor);
        $comparativoRows[] = [
            $mesesRotulos[$mesNumero - 1],
            Money::format($valor),
        ];
    }

    $serieComparativo = [[
        'label' => (string) $filtros['ano'],
        'color' => $paletaGraficos['primary'],
        'values' => $valoresComparativo,
        'value_labels' => $valoresFormatados,
    ]];
    $legendaComparativo = [[
        'color' => $paletaGraficos['primary'],
        'label' => (string) $filtros['ano'],
    ]];

    $chartComparativo = $totalComparativo > 0
        ? Chart::bar([
            'labels' => $mesesRotulos,
            'series' => $serieComparativo,
        ], [
            'id' => 'report-chart-comparativo',
            'title' => 'Comparativo de faturamento entre meses',
            'desc' => 'Faturamento mensal do ano selecionado.',
            'width' => 560,
            'height' => 310,
            'axis_format' => static fn (float $valor): string => Money::format((int) $valor),
        ])
        : $emptyChart();
}

// Donut de motivos de perda (admin).
$coresDonut = [
    $paletaGraficos['primary'],
    $paletaGraficos['warning'],
    $paletaGraficos['danger'],
    $paletaGraficos['info'],
    $paletaGraficos['success'],
    $paletaGraficos['muted'],
    $paletaGraficos['purple'],
    $paletaGraficos['amber'],
];
$motivosChart = [];
$motivosRows = [];
$legendaMotivos = [];
$totalMotivos = 0;
$i = 0;

foreach ($report->motivos as $motivo) {
    $totalMotivos += $motivo['total'];
    $cor = $coresDonut[$i % count($coresDonut)];
    $motivosChart[] = [
        'label' => $motivo['motivo'],
        'value' => $motivo['total'],
        'value_label' => (string) $motivo['total'],
        'color' => $cor,
    ];
    $legendaMotivos[] = [
        'color' => $cor,
        'label' => $motivo['motivo'],
        'value' => (string) $motivo['total'],
    ];
    $motivosRows[] = [
        $motivo['motivo'],
        (string) $motivo['total'],
        $formatarPercentual($motivo['percentual']),
    ];
    $i++;
}

$chartMotivos = $totalMotivos > 0
    ? Chart::donut($motivosChart, [
        'id' => 'report-chart-motivos',
        'title' => 'Motivos de perda',
        'desc' => 'Distribuição das perdas registradas por motivo no período.',
        'width' => 280,
        'height' => 230,
    ])
    : $emptyChart();

// Execuções por status.
$servicosChart = [];
$servicosRows = [];
$legendaServicos = [];
$totalServicos = (int) array_sum(array_column($report->servicos, 'total'));
$servicosAtivos = 0;
$i = 0;

$coresServico = [
    'planejado' => $paletaGraficos['muted'],
    'em_execucao' => $paletaGraficos['primary'],
    'pausado' => $paletaGraficos['warning'],
    'concluido' => $paletaGraficos['success'],
    'cancelado' => $paletaGraficos['danger'],
];

foreach ($report->servicos as $servico) {
    if ($servico['total'] <= 0) {
        continue;
    }

    if ($servico['status'] === 'em_execucao' || $servico['status'] === 'pausado') {
        $servicosAtivos += $servico['total'];
    }

    $cor = $coresServico[$servico['status']] ?? $coresDonut[$i % count($coresDonut)];
    $servicosChart[] = [
        'label' => $servico['label'],
        'value' => $servico['total'],
        'value_label' => (string) $servico['total'],
        'color' => $cor,
    ];
    $legendaServicos[] = [
        'color' => $cor,
        'label' => $servico['label'],
        'value' => (string) $servico['total'],
    ];
    $servicosRows[] = [
        $servico['label'],
        (string) $servico['total'],
        $formatarPercentual(
            $totalServicos > 0
                ? round(($servico['total'] / $totalServicos) * 100, 1)
                : 0.0
        ),
    ];
    $i++;
}

$chartServicos = $totalServicos > 0
    ? Chart::donut($servicosChart, [
        'id' => 'report-chart-servicos',
        'title' => 'Execuções por status',
        'desc' => 'Distribuição das execuções de serviço por status.',
        'width' => 280,
        'height' => 230,
    ])
    : $emptyChart();

// KPIs por papel.
$kpis = [];

if ($admin) {
    $kpis[] = [
        'label' => 'Faturamento',
        'value' => Money::format($report->faturamentoCentavos ?? 0),
        'icon' => 'chart',
        'hint' => 'Negócios ganhos com fechamento no período',
    ];
    $kpis[] = [
        'label' => 'Negócios ganhos',
        'value' => (string) $report->ganhos,
        'icon' => 'check',
        'hint' => 'Fechamentos no período',
    ];
    $kpis[] = [
        'label' => 'Ticket médio',
        'value' => $formatarMoeda($report->ticketCentavos),
        'icon' => 'chart',
        'hint' => 'Faturamento ÷ negócios ganhos',
    ];
    $kpis[] = [
        'label' => 'Conversão',
        'value' => $formatarPercentual($report->conversao),
        'icon' => 'target',
        'hint' => 'Ganhos ÷ (ganhos + perdidos)',
    ];
    $kpis[] = [
        'label' => 'Previsão ponderada',
        'value' => Money::format($report->previsaoCentavos ?? 0),
        'icon' => 'spark',
        'hint' => 'Negócios abertos com previsão no período',
    ];
    $kpis[] = [
        'label' => 'Ciclo médio',
        'value' => $formatarMedia($report->cicloDias, ' dias'),
        'icon' => 'clock',
        'hint' => 'Média entre criação e fechamento',
    ];
    $kpis[] = [
        'label' => 'Tempo de resposta',
        'value' => $formatarMedia($report->tempoRespostaHoras, ' h'),
        'icon' => 'clock',
        'hint' => 'Até o primeiro evento de etapa ou interação',
    ];
    $kpis[] = [
        'label' => 'Novos leads',
        'value' => (string) $report->novosLeads,
        'icon' => 'users',
        'hint' => 'Negócios criados no período',
    ];
} else {
    $kpis[] = [
        'label' => 'Negócios abertos',
        'value' => (string) $totalEtapas,
        'icon' => 'funnel',
        'hint' => 'Seus negócios abertos no período',
    ];
    $kpis[] = [
        'label' => 'Negócios ganhos',
        'value' => (string) $report->ganhos,
        'icon' => 'check',
        'hint' => 'Seus fechamentos no período',
    ];
    $kpis[] = [
        'label' => 'Novos leads',
        'value' => (string) $report->novosLeads,
        'icon' => 'users',
        'hint' => 'Seus negócios criados no período',
    ];
    $kpis[] = [
        'label' => 'Tempo de resposta',
        'value' => $formatarMedia($report->tempoRespostaHoras, ' h'),
        'icon' => 'clock',
        'hint' => 'Até o primeiro evento de etapa ou interação',
    ];
    $kpis[] = [
        'label' => 'Serviços ativos',
        'value' => (string) $servicosAtivos,
        'icon' => 'briefcase',
        'hint' => 'Em execução ou pausados',
    ];
}

$temAlgumDado = $totalEtapas > 0
    || $report->novosLeads > 0
    || $report->ganhos > 0
    || $totalServicos > 0
    || $totalEvolucao > 0
    || $totalComparativo > 0;
?>
<link rel="stylesheet" href="<?= e(asset('css/reports.css')) ?>">

<div class="reports-page" data-reports>
    <div class="page-head reports-head">
        <div>
            <h1 class="page-title"><?= e($tituloPagina) ?></h1>
            <p class="page-subtitle"><?= e($subtituloPagina) ?></p>
        </div>
        <div class="reports-head__period">
            <span class="reports-head__period-label">Período</span>
            <strong><?= e(ucfirst($filtros['label'])) ?></strong>
        </div>
    </div>

    <?php foreach ($mensagens as $mensagem): ?>
        <div class="alert alert--warning" role="alert"><?= e($mensagem) ?></div>
    <?php endforeach; ?>

    <form class="panel-card reports-filters" method="get" action="<?= e(url('/relatorios')) ?>" data-report-form>
        <div class="reports-filters__grid">
            <?php
            $id = 'report-periodo';
            $name = 'periodo';
            $label = 'Período';
            $value = $filtros['periodo'];
            $options = $opcoes['periodos'];
            $blank = null;
            $hint = null;
            $error = $erro('periodo');
            require BASE_PATH . '/frontend/components/ui/select.php';

            $anosOpcoes = array_map(
                static fn (int $ano): array => ['value' => (string) $ano, 'label' => (string) $ano],
                $opcoes['anos']
            );
            $id = 'report-ano';
            $name = 'ano';
            $label = 'Ano';
            $value = (string) $filtros['ano'];
            $options = $anosOpcoes;
            $blank = null;
            $hint = null;
            $error = $erro('ano');
            require BASE_PATH . '/frontend/components/ui/select.php';
            ?>

            <div class="reports-filter-recorte" data-report-recorte="mes" <?= $filtros['periodo'] === 'mes' ? '' : 'hidden' ?>>
                <?php
                $id = 'report-mes';
                $name = 'mes';
                $label = 'Mês';
                $value = (string) $filtros['mes'];
                $options = $opcoes['meses'];
                $blank = null;
                $hint = null;
                $error = $erro('mes');
                require BASE_PATH . '/frontend/components/ui/select.php';
                ?>
            </div>

            <div class="reports-filter-recorte" data-report-recorte="trimestre" <?= $filtros['periodo'] === 'trimestre' ? '' : 'hidden' ?>>
                <?php
                $id = 'report-trimestre';
                $name = 'trimestre';
                $label = 'Trimestre';
                $value = (string) $filtros['trimestre'];
                $options = $opcoes['trimestres'];
                $blank = null;
                $hint = null;
                $error = $erro('trimestre');
                require BASE_PATH . '/frontend/components/ui/select.php';
                ?>
            </div>

            <div class="reports-filter-recorte" data-report-recorte="semestre" <?= $filtros['periodo'] === 'semestre' ? '' : 'hidden' ?>>
                <?php
                $id = 'report-semestre';
                $name = 'semestre';
                $label = 'Semestre';
                $value = (string) $filtros['semestre'];
                $options = $opcoes['semestres'];
                $blank = null;
                $hint = null;
                $error = $erro('semestre');
                require BASE_PATH . '/frontend/components/ui/select.php';
                ?>
            </div>

            <?php
            if ($admin) {
                $id = 'report-responsavel';
                $name = 'responsavel_id';
                $label = 'Responsável';
                $value = $filtros['responsavel_id'] !== null ? (string) $filtros['responsavel_id'] : '';
                $options = $opcoes['responsaveis'];
                $blank = 'Todos';
                $hint = null;
                $error = $erro('responsavel_id');
                require BASE_PATH . '/frontend/components/ui/select.php';
            }

            $id = 'report-cliente';
            $name = 'cliente_id';
            $label = 'Cliente';
            $value = $filtros['cliente_id'] !== null ? (string) $filtros['cliente_id'] : '';
            $options = $opcoes['clientes'];
            $blank = 'Todos';
            $hint = null;
            $error = $erro('cliente_id');
            require BASE_PATH . '/frontend/components/ui/select.php';

            $id = 'report-origem';
            $name = 'origem';
            $label = 'Origem';
            $value = $filtros['origem'] ?? '';
            $options = $opcoes['origens'];
            $blank = 'Todas';
            $hint = null;
            $error = $erro('origem');
            require BASE_PATH . '/frontend/components/ui/select.php';
            ?>
        </div>

        <div class="reports-custom" data-report-custom>
            <div class="field<?= has_error($errors, 'de') ? ' field--error' : '' ?>">
                <label for="report-de">De</label>
                <input
                    id="report-de"
                    name="de"
                    type="date"
                    value="<?= e($filtros['de']) ?>"
                    <?= has_error($errors, 'de') ? 'aria-invalid="true" aria-describedby="report-de-error"' : '' ?>
                >
                <?php if (has_error($errors, 'de')): ?>
                    <p class="field__error" id="report-de-error"><?= e($erro('de')) ?></p>
                <?php endif; ?>
            </div>

            <div class="field<?= has_error($errors, 'ate') ? ' field--error' : '' ?>">
                <label for="report-ate">Até</label>
                <input
                    id="report-ate"
                    name="ate"
                    type="date"
                    value="<?= e($filtros['ate']) ?>"
                    <?= has_error($errors, 'ate') ? 'aria-invalid="true" aria-describedby="report-ate-error"' : '' ?>
                >
                <?php if (has_error($errors, 'ate')): ?>
                    <p class="field__error" id="report-ate-error"><?= e($erro('ate')) ?></p>
                <?php endif; ?>
            </div>

            <p class="reports-custom__hint">O intervalo personalizado é inclusivo nas duas datas.</p>
        </div>

        <div class="reports-filters__actions">
            <button class="btn btn--primary" type="submit">Aplicar</button>
            <a class="btn btn--ghost" href="<?= e(url('/relatorios')) ?>">Limpar</a>
            <span class="reports-filters__hint">Filtros inválidos são ignorados e o período padrão (mês corrente) é aplicado.</span>
        </div>
    </form>

    <?php if (!$temAlgumDado): ?>
        <div class="alert alert--info reports-empty-alert" role="status">
            Sem dados no período. Ajuste os filtros para consultar outros resultados.
        </div>
    <?php endif; ?>

    <section class="page-section reports-kpis" aria-labelledby="report-kpis-title">
        <div class="section-head">
            <h2 class="section-title" id="report-kpis-title"><?= $admin ? 'Indicadores do período' : 'Meus indicadores' ?></h2>
            <span class="section-hint"><?= e(ucfirst($filtros['label'])) ?></span>
        </div>
        <div class="kpi-grid">
            <?php foreach ($kpis as $kpi): ?>
                <?php $renderKpi($kpi); ?>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="reports-grid">
        <?php $renderChartPanel(
            'report-etapas',
            'Negócios por etapa',
            'Negócios abertos',
            $chartEtapas,
            $legendaEtapas,
            'Negócios abertos por etapa',
            ['Etapa', 'Negócios abertos'],
            $etapasRows,
            'report-panel--compact report-panel--legend-columns'
        ); ?>

        <?php $renderChartPanel(
            'report-evolucao',
            'Evolução do funil',
            'Quantidade por mês · últimos 12 meses',
            $chartEvolucao,
            $legendaEvolucao,
            'Negócios criados, ganhos e perdidos nos últimos 12 meses',
            ['Mês', 'Criados', 'Ganhos', 'Perdidos'],
            $evolucaoRows,
            'report-panel--grow'
        ); ?>

        <?php if ($admin): ?>
            <?php $renderChartPanel(
                'report-comparativo',
                'Comparativo entre meses',
                'Faturamento mês a mês',
                $chartComparativo,
                $legendaComparativo,
                'Faturamento mensal do ano selecionado',
                ['Mês', 'Faturamento'],
                $comparativoRows
            ); ?>
        <?php endif; ?>

        <?php if ($admin): ?>
            <?php $renderChartPanel(
                'report-motivos',
                'Motivos de perda',
                'Perdas no período',
                $chartMotivos,
                $legendaMotivos,
                'Distribuição dos motivos de perda',
                ['Motivo', 'Perdas', '%'],
                $motivosRows,
                'report-panel--compact'
            ); ?>
        <?php endif; ?>

        <?php $renderChartPanel(
            'report-servicos',
            'Execuções por status',
            'Visão atual',
            $chartServicos,
            $legendaServicos,
            'Execuções de serviço por status',
            ['Status', 'Execuções', '%'],
            $servicosRows,
            'report-panel--compact'
        ); ?>
    </div>

    <?php if ($admin): ?>
        <div class="reports-grid reports-grid--tables">
            <section class="panel-card report-panel" aria-labelledby="report-ranking-title">
                <div class="section-head report-panel__head">
                    <h2 class="section-title" id="report-ranking-title">Ranking por vendedor</h2>
                    <span class="section-hint">Top 10 por faturamento</span>
                </div>

                <?php if ($report->ranking !== []): ?>
                    <div class="report-table-wrap">
                        <table class="report-table">
                            <caption>Ranking de vendedores por faturamento no período</caption>
                            <thead>
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">Vendedor</th>
                                    <th scope="col">Ganhos</th>
                                    <th scope="col">Faturamento</th>
                                    <th scope="col">Conversão</th>
                                    <th scope="col">Ticket médio</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($report->ranking as $posicao => $vendedor): ?>
                                    <tr>
                                        <td><?= e((string) ($posicao + 1)) ?></td>
                                        <td><?= e(trim($vendedor['nome'] . ' ' . $vendedor['sobrenome'])) ?></td>
                                        <td><?= e((string) $vendedor['ganhos']) ?></td>
                                        <td><?= e(Money::format($vendedor['faturamento_centavos'])) ?></td>
                                        <td><?= e($formatarPercentual($vendedor['conversao'])) ?></td>
                                        <td><?= e($formatarMoeda($vendedor['ticket_centavos'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <?php $renderEmpty(
                        'Sem ganhos no período',
                        'O ranking aparece quando houver negócios ganhos no período selecionado.',
                        'target'
                    ); ?>
                <?php endif; ?>
            </section>
        </div>
    <?php endif; ?>
</div>
