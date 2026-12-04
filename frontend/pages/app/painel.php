<?php

declare(strict_types=1);

use App\DTO\DashboardLossReason;
use App\Support\Money;
use App\Support\Navigation;

/**
 * Painel de gestão (TASK-20).
 *
 * @var \App\Models\Usuario $usuario
 * @var \App\DTO\DashboardData $dashboard
 * @var array<int, \App\Models\Proposta> $aprovacoes
 * @var array<int, array{key:string,label:string,path:string,icon:string,route:string}> $navItems
 * @var array<int, array{key:string,label:string,path:string,icon:string,route:string}> $settingsItems
 */
$conta = $usuario->conta;
$admin = $dashboard->admin;
$aprovacoes = $aprovacoes ?? [];

$hoje = new DateTimeImmutable('today');

$trialDias = null;
if ($conta->statusConta->isTrial() && $conta->trialFim !== null) {
    $fim = $conta->trialFim->setTime(0, 0);
    $trialDias = $fim < $hoje ? 0 : (int) $hoje->diff($fim)->days;
}

$modulos = [];
foreach (Navigation::items() as $item) {
    $modulos[$item['key']] = Navigation::isAvailable($item);
}

$atalhos = [
    ['label' => 'Novo negócio', 'path' => '/funil?novo=1', 'icon' => 'plus', 'disponivel' => $modulos['funil'], 'hint' => 'Disponível quando o Funil for entregue.'],
    ['label' => 'Novo cliente', 'path' => '/clientes?novo=1', 'icon' => 'users', 'disponivel' => $modulos['clientes'], 'hint' => 'Disponível quando Clientes for entregue.'],
    ['label' => 'Ver relatórios', 'path' => '/relatorios', 'icon' => 'chart', 'disponivel' => $modulos['relatorios'], 'hint' => 'Disponível quando Relatórios for entregue.'],
];

if (!$admin) {
    $atalhos = array_values(array_filter($atalhos, static fn (array $atalho): bool => $atalho['label'] !== 'Novo cliente'));
}

$atividadesCount = count($dashboard->atividades);

$formatarMoeda = static fn (?int $centavos): string => $centavos === null ? '—' : Money::format($centavos);
$formatarPercentual = static fn (?float $valor): string => $valor === null
    ? '—'
    : number_format($valor, 0, ',', '.') . '%';
$formatarMinutos = static function (?int $minutos): string {
    if ($minutos === null) {
        return '—';
    }

    if ($minutos < 60) {
        return $minutos . 'min';
    }

    $horas = intdiv($minutos, 60);
    $restante = $minutos % 60;

    return $restante === 0
        ? $horas . 'h'
        : $horas . 'h ' . $restante . 'min';
};

$linkRelatorios = $modulos['relatorios'] ? '/relatorios' : null;
$linkFunil = $modulos['funil'] ? '/funil' : null;
$linkExecucoes = $modulos['execucoes'] ? '/servicos/execucao' : null;

$faturamentoSemanal = $dashboard->faturamentoSemanal;
$leadsSemanais = $dashboard->leadsSemanais;
$metaCentavos = $dashboard->metaCentavos;
$faturamentoCentavos = $dashboard->faturamentoCentavos;
$metaPercentual = $metaCentavos !== null && $metaCentavos > 0
    ? min(100, max(0, (int) round((($faturamentoCentavos ?? 0) / $metaCentavos) * 100)))
    : 0;
$faltamMetaCentavos = $metaCentavos !== null
    ? max(0, $metaCentavos - ($faturamentoCentavos ?? 0))
    : null;

$semanasFaturamento = $faturamentoSemanal !== []
    ? array_map(static fn (array $item): int => (int) $item['valor_centavos'], $faturamentoSemanal)
    : [0, 0, 0, 0];
$semanasLeads = $leadsSemanais !== []
    ? array_map(static fn (array $item): int => (int) $item['total'], $leadsSemanais)
    : [0, 0, 0, 0];
$metaSemanalCentavos = $metaCentavos !== null ? (int) round($metaCentavos / 4) : 0;

$rotulosFaturamento = array_map(
    static fn (int $indice): string => 'S' . ($indice + 1),
    array_keys($semanasFaturamento)
);
$rotulosLeads = array_map(
    static fn (int $indice): string => 'S' . ($indice + 1),
    array_keys($semanasLeads)
);

$valoresTempo = [];
$rotulosTempo = [];

foreach ($dashboard->tempoResposta as $item) {
    $rotulosTempo[] = (string) ($item['label'] ?? '');
    $valoresTempo[] = $item['minutos'] !== null ? (int) $item['minutos'] : 0;
}

if ($valoresTempo === []) {
    $rotulosTempo = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex'];
    $valoresTempo = [0, 0, 0, 0, 0];
}

$tempoMedio = null;
$temposValidos = array_values(array_filter($valoresTempo, static fn (int $valor): bool => $valor > 0));

if ($temposValidos !== []) {
    $tempoMedio = (int) round(array_sum($temposValidos) / count($temposValidos));
}

$variacaoTempo = null;
if (count($temposValidos) > 1) {
    $variacaoTempo = end($temposValidos) - $temposValidos[0];
}
$variacaoTempoLabel = $variacaoTempo === null
    ? '—'
    : ($variacaoTempo > 0 ? '+' : '-') . $formatarMinutos(abs($variacaoTempo));

$chartLine = static function (array $valores, array $rotulos, int $largura = 412, int $altura = 150): array {
    $esquerda = 56;
    $topo = 18;
    $larguraPlot = 300;
    $alturaPlot = 110;
    $total = max(1, count($valores) - 1);
    $maximo = max($valores !== [] ? $valores : [0]);
    $maximo = $maximo > 0 ? $maximo : 1;
    $pontos = [];

    foreach ($valores as $indice => $valor) {
        $x = $esquerda + (($larguraPlot / $total) * $indice);
        $y = $topo + $alturaPlot - (($valor / $maximo) * $alturaPlot);
        $pontos[] = [
            'x' => round($x, 2),
            'y' => round($y, 2),
            'valor' => $valor,
            'rotulo' => $rotulos[$indice] ?? '',
        ];
    }

    $linha = '';

    foreach ($pontos as $indice => $ponto) {
        $linha .= ($indice === 0 ? 'M' : ' L') . $ponto['x'] . ' ' . $ponto['y'];
    }

    $base = $topo + $alturaPlot;
    $area = sprintf(
        'M%s %s L%s %s L%s %s L%s %s Z',
        $pontos[0]['x'] ?? $esquerda,
        $base,
        $pontos[0]['x'] ?? $esquerda,
        $pontos[0]['y'] ?? $base,
        end($pontos)['x'] ?? $esquerda,
        end($pontos)['y'] ?? $base,
        end($pontos)['x'] ?? $esquerda,
        $base
    );

    return ['pontos' => $pontos, 'linha' => $linha, 'area' => $area, 'largura' => $largura, 'altura' => $altura, 'base' => $base];
};

$chartLeads = $chartLine($semanasLeads, $rotulosLeads);
$chartTempo = $chartLine($valoresTempo, $rotulosTempo);

$valoresFaturamentoPlot = array_map(static fn (int $centavos): float => $centavos / 100, $semanasFaturamento);
$metaSemanalPlot = $metaSemanalCentavos / 100;
$maxFaturamentoPlot = max(array_merge([$metaSemanalPlot, 1.0], $valoresFaturamentoPlot));
$chartLargura = 412;
$chartAltura = 150;
$plotTopo = 20;
$plotAltura = 100;
$barraLargura = 42;
$barraCentros = [90, 168, 246, 324];
$chartFaturamento = [];

foreach ($valoresFaturamentoPlot as $indice => $valor) {
    $alturaBarra = $maxFaturamentoPlot > 0 ? ($valor / $maxFaturamentoPlot) * $plotAltura : 0;
    $chartFaturamento[] = [
        'x' => $barraCentros[$indice] - ($barraLargura / 2),
        'y' => $plotTopo + ($plotAltura - $alturaBarra),
        'altura' => $alturaBarra,
        'valor' => $semanasFaturamento[$indice],
        'rotulo' => $rotulosFaturamento[$indice] ?? '',
    ];
}

$metaLinhaY = $plotTopo + ($plotAltura - (($metaSemanalPlot / $maxFaturamentoPlot) * $plotAltura));

$etapasAbertas = $dashboard->etapasAbertas;
$maxEtapa = max(array_merge([1], array_map(static fn (array $item): int => (int) $item['total'], $etapasAbertas)));
$totalEtapasAbertas = array_sum(array_map(static fn (array $item): int => (int) $item['total'], $etapasAbertas));
$ganhosMes = $dashboard->ganhosMes;

$servicosTotal = $dashboard->servicosTotal;
$servicosEmExecucao = $dashboard->servicosEmExecucao;
$servicosAgendados = $dashboard->servicosAgendados;
$percentualExecucao = $servicosTotal > 0 ? ($servicosEmExecucao / $servicosTotal) * 100 : 0;
$percentualAgendados = $servicosTotal > 0 ? ($servicosAgendados / $servicosTotal) * 100 : 0;

$atividadesConcluidas = 0;
?>
<?php if ($aprovacoes !== []): ?>
    <link rel="stylesheet" href="<?= e(asset('css/clients.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/deal-proposals.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/proposal-approval.css')) ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>">
<div class="painel-page">
    <header class="painel-head">
        <h1 class="painel-title">Bem vindo de volta</h1>
        <p class="painel-subtitle">Acompanhe atividades, serviços e faturamento com clareza.</p>
    </header>

    <?php if ($trialDias !== null): ?>
        <div class="alert alert--<?= $trialDias === 0 ? 'warning' : 'info' ?> painel-alert" role="status">
            <?php if ($trialDias === 0): ?>
                <strong>Hoje é o último dia do seu teste gratuito.</strong> Ative seu plano para continuar usando o sistema.
            <?php else: ?>
                <strong>Teste gratuito:</strong> <?= e((string) $trialDias) ?> dia(s) restante(s) até <?= e($conta->trialFim?->format('d/m/Y') ?? '—') ?>.
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <section class="painel-kpis" aria-label="Resumo do painel">
        <details class="painel-kpi painel-kpi--shortcuts">
            <summary class="painel-kpi__summary">
                <span class="painel-kpi__icon" aria-hidden="true">
                    <img class="painel-icon painel-icon--light" src="<?= e(asset('icons/layers.png')) ?>" alt="" width="20" height="20">
                </span>
                <span class="painel-kpi__body">
                    <span class="painel-kpi__label">Acesso rápido</span>
                    <span class="painel-kpi__value"><?= e((string) count($atalhos)) ?> atalhos</span>
                    <span class="painel-kpi__link">Abrir atalhos →</span>
                </span>
            </summary>
            <div class="painel-shortcuts">
                <?php foreach ($atalhos as $atalho): ?>
                    <?php if ($atalho['disponivel']): ?>
                        <a class="painel-shortcut" href="<?= e(url($atalho['path'])) ?>">
                            <img class="painel-shortcut__icon" src="<?= e(asset('icons/' . ($atalho['icon'] === 'briefcase' ? 'briefCase' : $atalho['icon']) . '.png')) ?>" alt="" width="16" height="16">
                            <span><?= e($atalho['label']) ?></span>
                        </a>
                    <?php else: ?>
                        <span class="painel-shortcut is-disabled" aria-disabled="true" title="<?= e($atalho['hint']) ?>">
                            <img class="painel-shortcut__icon" src="<?= e(asset('icons/' . ($atalho['icon'] === 'briefcase' ? 'briefCase' : $atalho['icon']) . '.png')) ?>" alt="" width="16" height="16">
                            <span><?= e($atalho['label']) ?></span>
                        </span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </details>

        <a class="painel-kpi" href="<?= e(url($linkExecucoes ?? '/servicos/execucao')) ?>">
            <span class="painel-kpi__icon" aria-hidden="true">
                <img class="painel-icon painel-icon--light" src="<?= e(asset('icons/briefCase.png')) ?>" alt="" width="20" height="18">
            </span>
            <span class="painel-kpi__body">
                <span class="painel-kpi__label">Serviços em execução</span>
                <span class="painel-kpi__value"><?= e((string) $dashboard->execucoesAtivas) ?></span>
                <span class="painel-kpi__link">Ver todas →</span>
            </span>
        </a>

        <a class="painel-kpi" href="<?= e(url($linkExecucoes ?? '/servicos/execucao')) ?>">
            <span class="painel-kpi__icon" aria-hidden="true">
                <img class="painel-icon painel-icon--light" src="<?= e(asset('icons/checkSquare.png')) ?>" alt="" width="19" height="19">
            </span>
            <span class="painel-kpi__body">
                <span class="painel-kpi__label">Concluídos este mês</span>
                <span class="painel-kpi__value"><?= e((string) $dashboard->concluidosMes) ?></span>
                <span class="painel-kpi__link">Ver todas →</span>
            </span>
        </a>

        <?php if ($admin): ?>
            <a class="painel-kpi" href="<?= e(url($linkRelatorios ?? '/relatorios')) ?>">
                <span class="painel-kpi__icon" aria-hidden="true">
                    <img class="painel-icon painel-icon--light" src="<?= e(asset('icons/moneyWalletOpen.png')) ?>" alt="" width="24" height="24">
                </span>
                <span class="painel-kpi__body">
                    <span class="painel-kpi__label">Faturamento do mês</span>
                    <span class="painel-kpi__value"><?= e($formatarMoeda($dashboard->faturamentoCentavos)) ?></span>
                    <span class="painel-kpi__link">Ver todas →</span>
                </span>
            </a>
        <?php else: ?>
            <a class="painel-kpi" href="<?= e(url($linkFunil ?? '/funil')) ?>">
                <span class="painel-kpi__icon" aria-hidden="true">
                    <img class="painel-icon painel-icon--light" src="<?= e(asset('icons/users.png')) ?>" alt="" width="19" height="16">
                </span>
                <span class="painel-kpi__body">
                    <span class="painel-kpi__label">Novos leads</span>
                    <span class="painel-kpi__value"><?= e((string) $dashboard->novosLeadsMes) ?></span>
                    <span class="painel-kpi__link">Ver funil →</span>
                </span>
            </a>
        <?php endif; ?>
    </section>

    <div class="painel-grid">
        <section class="painel-card painel-activities" aria-labelledby="painel-atividades-titulo">
            <div class="painel-card__head">
                <h2 class="painel-card__title" id="painel-atividades-titulo">Atividades de hoje</h2>
                <span class="painel-card__meta"><?= e((string) $atividadesConcluidas) ?> de <?= e((string) $atividadesCount) ?> concluídas</span>
            </div>

            <?php if ($dashboard->atividades === []): ?>
                <div class="painel-empty">
                    <span class="painel-empty__icon" aria-hidden="true">
                        <img class="painel-icon" src="<?= e(asset('icons/clock.png')) ?>" alt="" width="19" height="19">
                    </span>
                    <strong>Nenhuma atividade para hoje</strong>
                    <span>Tarefas pendentes e negócios com previsão de fechamento aparecerão aqui.</span>
                </div>
            <?php else: ?>
                <ul class="painel-activities__list" aria-label="Atividades de hoje">
                    <?php foreach ($dashboard->atividades as $indice => $atividade): ?>
                        <?php
                        $tituloMinusculo = mb_strtolower($atividade->titulo);
                        $iconeAtividade = 'clipboard';

                        if (str_contains($tituloMinusculo, 'reuni')) {
                            $iconeAtividade = 'calendar';
                        } elseif (str_contains($tituloMinusculo, 'enviar') || str_contains($tituloMinusculo, 'proposta')) {
                            $iconeAtividade = 'mail';
                        } elseif (str_contains($tituloMinusculo, 'ligar') || str_contains($tituloMinusculo, 'cobrar')) {
                            $iconeAtividade = 'phone';
                        }

                        $iconeClaro = $indice % 2 === 0;
                        ?>
                        <li class="painel-activity">
                            <span class="painel-activity__check" aria-hidden="true"></span>
                            <span class="painel-activity__icon<?= $iconeClaro ? ' is-primary' : ' is-light' ?>" aria-hidden="true">
                                <img class="painel-icon<?= $iconeClaro ? ' painel-icon--light' : '' ?>" src="<?= e(asset('icons/' . $iconeAtividade . '.png')) ?>" alt="" width="18" height="18">
                            </span>
                            <a class="painel-activity__body" href="<?= e(url($atividade->url)) ?>">
                                <span class="painel-activity__title"><?= e($atividade->titulo) ?></span>
                                <span class="painel-activity__context"><?= e($atividade->contexto !== '' ? $atividade->contexto : 'Sem contexto') ?></span>
                            </a>
                            <span class="painel-activity__time"><?= e($atividade->horario) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <aside class="painel-card painel-intel" aria-labelledby="painel-intel-titulo">
            <div class="painel-card__head painel-card__head--compact">
                <h2 class="painel-card__title" id="painel-intel-titulo">Inteligência comercial</h2>
            </div>

            <dl class="painel-intel__facts">
                <div class="painel-intel__row">
                    <dt>Previsão ponderada</dt>
                    <dd><?= e($formatarMoeda($dashboard->previsaoCentavos)) ?></dd>
                </div>
                <div class="painel-intel__row">
                    <dt>Taxa de conversão</dt>
                    <dd><?= e($formatarPercentual($dashboard->conversao)) ?></dd>
                </div>
                <div class="painel-intel__row">
                    <dt>Ciclo médio de venda</dt>
                    <dd><?= $dashboard->cicloMedioDias !== null ? e((string) $dashboard->cicloMedioDias) . ' dias' : '—' ?></dd>
                </div>
                <div class="painel-intel__row">
                    <dt>Maior gargalo</dt>
                    <dd><?= e($dashboard->maiorGargalo ?? '—') ?></dd>
                </div>
            </dl>

            <div class="painel-intel__group">
                <h3 class="painel-intel__group-title">Ranking por vendedor</h3>

                <?php if ($dashboard->rankingVendedores === []): ?>
                    <p class="painel-intel__empty">Nenhum vendedor com faturamento no período.</p>
                <?php else: ?>
                    <?php $maxRanking = max(array_map(static fn (array $vendedor): int => (int) $vendedor['total_centavos'], $dashboard->rankingVendedores)); ?>
                    <div class="painel-ranking">
                        <?php foreach ($dashboard->rankingVendedores as $vendedor): ?>
                            <?php $percentualRanking = $maxRanking > 0 ? (((int) $vendedor['total_centavos'] / $maxRanking) * 100) : 0; ?>
                            <div class="painel-ranking__item">
                                <div class="painel-ranking__row">
                                    <span><?= e($vendedor['nome'] !== '' ? $vendedor['nome'] : 'Usuário') ?></span>
                                    <strong><?= e($formatarMoeda((int) $vendedor['total_centavos'])) ?></strong>
                                </div>
                                <span class="painel-ranking__bar">
                                    <span class="painel-ranking__fill" style="width: <?= e((string) round($percentualRanking, 1)) ?>%"></span>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="painel-intel__group">
                <h3 class="painel-intel__group-title">Motivos de perda</h3>

                <?php if ($dashboard->motivosPerda === []): ?>
                    <p class="painel-intel__empty">Sem perdas registradas no período.</p>
                <?php else: ?>
                    <dl class="painel-intel__facts painel-intel__facts--reasons">
                        <?php foreach ($dashboard->motivosPerda as $motivo): ?>
                            <?php if (!$motivo instanceof DashboardLossReason) {
                                continue;
                            } ?>
                            <div class="painel-intel__row">
                                <dt><?= e($motivo->motivo) ?></dt>
                                <dd><?= e((string) $motivo->total) ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
            </div>
        </aside>
    </div>

    <section class="painel-card painel-month" aria-labelledby="painel-mes-titulo">
        <div class="painel-card__head">
            <h2 class="painel-card__title" id="painel-mes-titulo">KPIs do mês</h2>
        </div>

        <div class="painel-charts">
            <article class="painel-chart">
                <div class="painel-chart__head">
                    <h3 class="painel-chart__title">Faturamento semanal</h3>
                    <span class="painel-chart__tag"><?= e((string) $metaPercentual) ?>% da meta</span>
                </div>
                <p class="painel-chart__value"><?= e($formatarMoeda($faturamentoCentavos)) ?></p>
                <div class="painel-chart__canvas">
                    <svg class="painel-chart__svg" viewBox="0 0 412 150" role="img" aria-label="Faturamento por semana">
                        <line x1="33" y1="<?= e((string) round($metaLinhaY, 2)) ?>" x2="379" y2="<?= e((string) round($metaLinhaY, 2)) ?>" stroke="#FCAE0D" stroke-width="1.2" stroke-dasharray="4 4"></line>
                        <text x="379" y="<?= e((string) round($metaLinhaY - 4, 2)) ?>" text-anchor="end" fill="#FCAE0D" font-size="10" font-family="Poppins, sans-serif" font-weight="600">Meta <?= e(number_format($metaSemanalPlot / 1000, 0, ',', '.')) ?>k</text>
                        <?php foreach ($chartFaturamento as $barra): ?>
                            <rect x="<?= e((string) round($barra['x'], 2)) ?>" y="<?= e((string) round($barra['y'], 2)) ?>" width="42" height="<?= e((string) round(max(0, $barra['altura']), 2)) ?>" rx="7" fill="#4E55B9"></rect>
                            <text x="<?= e((string) round($barra['x'] + 21, 2)) ?>" y="<?= e((string) round($barra['y'] - 7, 2)) ?>" text-anchor="middle" fill="#6B7099" font-size="10" font-family="Poppins, sans-serif"><?= e(number_format($barra['valor'] / 100000, 0, ',', '.')) ?>k</text>
                            <text x="<?= e((string) round($barra['x'] + 21, 2)) ?>" y="141" text-anchor="middle" fill="#6B7099" font-size="10" font-family="Poppins, sans-serif"><?= e($barra['rotulo']) ?></text>
                        <?php endforeach; ?>
                    </svg>
                </div>
            </article>

            <article class="painel-chart">
                <div class="painel-chart__head">
                    <h3 class="painel-chart__title">Negócios por etapa</h3>
                    <span class="painel-chart__tag"><?= e((string) $ganhosMes) ?> ganhos no mês</span>
                </div>
                <p class="painel-chart__value"><?= e((string) $totalEtapasAbertas) ?> no funil</p>
                <div class="painel-chart__canvas painel-chart__canvas--bars">
                    <?php foreach ($etapasAbertas as $etapa): ?>
                        <?php $percentualEtapa = $maxEtapa > 0 ? (((int) $etapa['total'] / $maxEtapa) * 100) : 0; ?>
                        <div class="painel-stage-row">
                            <span class="painel-stage-row__label"><?= e($etapa['label']) ?></span>
                            <span class="painel-stage-row__track">
                                <span class="painel-stage-row__fill" style="width: <?= e((string) round($percentualEtapa, 1)) ?>%"></span>
                            </span>
                            <span class="painel-stage-row__count"><?= e((string) $etapa['total']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>

            <article class="painel-chart">
                <div class="painel-chart__head">
                    <h3 class="painel-chart__title">Meta do mês</h3>
                    <span class="painel-chart__tag">faltam <?= e($formatarMoeda($faltamMetaCentavos)) ?></span>
                </div>
                <p class="painel-chart__value"><?= e($formatarMoeda($faturamentoCentavos)) ?></p>
                <div class="painel-chart__canvas painel-chart__canvas--center">
                    <?php $circunferencia = 2 * M_PI * 53; ?>
                    <?php $arco = ($metaPercentual / 100) * $circunferencia; ?>
                    <div class="painel-donut">
                        <svg class="painel-donut__svg" viewBox="0 0 140 140" aria-hidden="true">
                            <circle cx="70" cy="70" r="53" fill="none" stroke="#CBE2FE" stroke-width="20"></circle>
                            <circle cx="70" cy="70" r="53" fill="none" stroke="#4E55B9" stroke-width="20" stroke-linecap="round" stroke-dasharray="<?= e((string) round($arco, 2)) ?> <?= e((string) round($circunferencia, 2)) ?>" transform="rotate(-90 70 70)"></circle>
                        </svg>
                        <span class="painel-donut__label">
                            <strong><?= e((string) $metaPercentual) ?>%</strong>
                            <small>da meta</small>
                        </span>
                    </div>
                </div>
            </article>

            <article class="painel-chart">
                <div class="painel-chart__head">
                    <h3 class="painel-chart__title">Novos leads</h3>
                    <span class="painel-chart__tag"><?= e((string) $dashboard->novosLeadsMes) ?> no mês</span>
                </div>
                <p class="painel-chart__value"><?= e((string) $dashboard->novosLeadsMes) ?></p>
                <div class="painel-chart__canvas">
                    <svg class="painel-chart__svg" viewBox="0 0 <?= e((string) $chartLeads['largura']) ?> <?= e((string) $chartLeads['altura']) ?>" role="img" aria-label="Novos leads por semana">
                        <path d="<?= e($chartLeads['area']) ?>" fill="#E8E6F5"></path>
                        <path d="<?= e($chartLeads['linha']) ?>" fill="none" stroke="#4E55B9" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"></path>
                        <?php foreach ($chartLeads['pontos'] as $ponto): ?>
                            <circle cx="<?= e((string) $ponto['x']) ?>" cy="<?= e((string) $ponto['y']) ?>" r="4" fill="#4E55B9"></circle>
                            <text x="<?= e((string) $ponto['x']) ?>" y="<?= e((string) round($ponto['y'] - 9, 2)) ?>" text-anchor="middle" fill="#6B7099" font-size="10" font-family="Poppins, sans-serif"><?= e((string) $ponto['valor']) ?></text>
                            <text x="<?= e((string) $ponto['x']) ?>" y="141" text-anchor="middle" fill="#6B7099" font-size="10" font-family="Poppins, sans-serif"><?= e($ponto['rotulo']) ?></text>
                        <?php endforeach; ?>
                    </svg>
                </div>
            </article>

            <article class="painel-chart">
                <div class="painel-chart__head">
                    <h3 class="painel-chart__title">Tempo de resposta</h3>
                    <span class="painel-chart__tag"><?= e($variacaoTempoLabel) ?></span>
                </div>
                <p class="painel-chart__value"><?= e($formatarMinutos($tempoMedio)) ?></p>
                <div class="painel-chart__canvas">
                    <svg class="painel-chart__svg" viewBox="0 0 <?= e((string) $chartTempo['largura']) ?> <?= e((string) $chartTempo['altura']) ?>" role="img" aria-label="Tempo de resposta por dia">
                        <path d="<?= e($chartTempo['area']) ?>" fill="#E8E6F5"></path>
                        <path d="<?= e($chartTempo['linha']) ?>" fill="none" stroke="#4E55B9" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"></path>
                        <?php foreach ($chartTempo['pontos'] as $ponto): ?>
                            <circle cx="<?= e((string) $ponto['x']) ?>" cy="<?= e((string) $ponto['y']) ?>" r="4" fill="#4E55B9"></circle>
                            <text x="<?= e((string) $ponto['x']) ?>" y="<?= e((string) round($ponto['y'] - 9, 2)) ?>" text-anchor="middle" fill="#6B7099" font-size="10" font-family="Poppins, sans-serif"><?= e((string) $ponto['valor']) ?></text>
                            <text x="<?= e((string) $ponto['x']) ?>" y="141" text-anchor="middle" fill="#6B7099" font-size="10" font-family="Poppins, sans-serif"><?= e($ponto['rotulo']) ?></text>
                        <?php endforeach; ?>
                    </svg>
                </div>
            </article>

            <article class="painel-chart">
                <div class="painel-chart__head">
                    <h3 class="painel-chart__title">Serviços</h3>
                    <span class="painel-chart__tag"><?= e($formatarMoeda($dashboard->ticketMedioCentavos)) ?> ticket médio</span>
                </div>
                <p class="painel-chart__value"><?= e((string) $servicosTotal) ?> no total</p>
                <div class="painel-chart__canvas painel-chart__canvas--center">
                    <div class="painel-services">
                        <div class="painel-donut painel-donut--services" style="--execucao: <?= e((string) round($percentualExecucao, 2)) ?>%; --agendados: <?= e((string) round($percentualExecucao + $percentualAgendados, 2)) ?>%">
                            <span class="painel-donut__label">
                                <strong><?= e((string) $servicosEmExecucao) ?>/<?= e((string) $servicosTotal) ?></strong>
                                <small>em execução</small>
                            </span>
                        </div>
                        <div class="painel-services__legend">
                            <span class="painel-services__legend-item"><i class="painel-services__dot painel-services__dot--primary"></i>Em execução <?= e((string) $servicosEmExecucao) ?></span>
                            <span class="painel-services__legend-item"><i class="painel-services__dot painel-services__dot--amber"></i>Agendados <?= e((string) $servicosAgendados) ?></span>
                        </div>
                    </div>
                </div>
            </article>
        </div>
    </section>

    <?php if ($aprovacoes !== []): ?>
        <section class="painel-approvals" aria-labelledby="painel-aprovacoes-titulo">
            <div class="painel-card__head">
                <h2 class="painel-card__title" id="painel-aprovacoes-titulo">Aprovações de proposta</h2>
                <span class="painel-card__meta"><?= e($admin ? 'Aprovações pendentes' : 'Atualizações de aprovação') ?></span>
            </div>

            <div class="painel-card">
                <ul class="approval-activities" aria-label="Aprovações de proposta">
                    <?php foreach ($aprovacoes as $aprovacao): ?>
                        <?php
                        $propostaUrl = url(
                            '/funil?negocio=' . $aprovacao->negocioId
                            . '&aba=proposta&proposta=' . $aprovacao->id
                        );
                        $contexto = implode(' · ', array_filter(
                            [$aprovacao->clienteNome ?? '', $aprovacao->negocioTitulo ?? ''],
                            static fn (string $parte): bool => $parte !== ''
                        ));
                        ?>
                        <li class="approval-activity" data-approval-activity>
                            <?php if ($admin): ?>
                                <button
                                    class="approval-activity__button"
                                    type="button"
                                    data-approval-open
                                    data-approval-target="approval-<?= e((string) $aprovacao->id) ?>"
                                    aria-haspopup="dialog"
                                >
                                    <span class="approval-activity__icon" aria-hidden="true">!</span>
                                    <span class="approval-activity__body">
                                        <span class="approval-activity__title">Aprovação de proposta pendente</span>
                                        <span class="approval-activity__meta">
                                            <?= e($aprovacao->solicitanteCompleto()) ?>
                                            · <?= e($contexto !== '' ? $contexto : 'Negócio') ?>
                                        </span>
                                        <span class="approval-activity__meta">
                                            <?= e(datetime_br($aprovacao->aprovacaoSolicitadaEm?->format('Y-m-d H:i:s'))) ?>
                                            · <?= e($aprovacao->valorFormatado()) ?>
                                        </span>
                                    </span>
                                    <span class="approval-activity__badge approval-activity__badge--pendente">Aguardando</span>
                                </button>
                            <?php else: ?>
                                <?php
                                $tituloAtividade = $aprovacao->aprovacaoPendente()
                                    ? 'Aguardando aprovação'
                                    : ($aprovacao->aprovacaoAprovada() ? 'Proposta aprovada' : 'Proposta recusada');
                                $dataAtividade = $aprovacao->aprovacaoDecididaEm ?? $aprovacao->aprovacaoSolicitadaEm;
                                ?>
                                <a class="approval-activity__button" href="<?= e($propostaUrl) ?>">
                                    <span class="approval-activity__icon approval-activity__icon--<?= e((string) $aprovacao->statusAprovacao) ?>" aria-hidden="true">
                                        <?= $aprovacao->aprovacaoAprovada() ? '✓' : '!' ?>
                                    </span>
                                    <span class="approval-activity__body">
                                        <span class="approval-activity__title">
                                            <?= e($tituloAtividade) ?>
                                        </span>
                                        <span class="approval-activity__meta">
                                            <?= e($contexto !== '' ? $contexto : 'Negócio') ?>
                                        </span>
                                        <span class="approval-activity__meta">
                                            <?= e(datetime_br($dataAtividade?->format('Y-m-d H:i:s'))) ?>
                                            <?php if ($aprovacao->aprovacaoRecusada() && $aprovacao->aprovacaoMotivo !== null): ?>
                                                · <?= e($aprovacao->aprovacaoMotivo) ?>
                                            <?php endif; ?>
                                        </span>
                                    </span>
                                    <span class="approval-activity__badge approval-activity__badge--<?= e((string) $aprovacao->statusAprovacao) ?>">
                                        <?= e($aprovacao->aprovacaoLabel()) ?>
                                    </span>
                                </a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($admin): ?>
                    <?php foreach ($aprovacoes as $aprovacao): ?>
                        <dialog
                            class="clients-dialog approval-dialog"
                            id="approval-<?= e((string) $aprovacao->id) ?>"
                            data-approval-dialog
                            aria-labelledby="approval-title-<?= e((string) $aprovacao->id) ?>"
                        >
                            <form
                                class="clients-dialog__form approval-dialog__form"
                                method="post"
                                action="<?= e(url('/funil/negocios/' . $aprovacao->negocioId . '/propostas/' . $aprovacao->id . '/aprovacao')) ?>"
                                data-approval-form
                            >
                                <?= csrf_field() ?>
                                <input type="hidden" name="acao" value="" data-approval-action>

                                <header class="clients-dialog__head approval-dialog__head">
                                    <div class="approval-dialog__heading">
                                        <span class="approval-dialog__icon" aria-hidden="true">!</span>
                                        <div>
                                            <h2 class="clients-dialog__title" id="approval-title-<?= e((string) $aprovacao->id) ?>">
                                                Aprovação de proposta
                                            </h2>
                                            <p class="approval-dialog__subtitle">
                                                <?= e($aprovacao->clienteNome ?? 'Cliente') ?>
                                                <?= $aprovacao->negocioTitulo !== null ? ' · ' . e($aprovacao->negocioTitulo) : '' ?>
                                            </p>
                                        </div>
                                    </div>
                                    <button class="clients-dialog__close" type="button" data-approval-close aria-label="Fechar"><img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="16" height="16"></button>
                                </header>

                                <div class="approval-dialog__body">
                                    <div class="approval-dialog__section-head">
                                        <h3>Itens do orçamento</h3>
                                        <span class="deal-proposals__tag">Visível ao cliente</span>
                                    </div>

                                    <?php if ($aprovacao->itens !== []): ?>
                                        <div class="deal-proposals__table-wrap">
                                            <table class="deal-proposals__table deal-proposals__table--history">
                                                <caption class="sr-only">Itens da proposta em aprovação</caption>
                                                <thead>
                                                    <tr>
                                                        <th scope="col">Item</th>
                                                        <th scope="col" class="deal-proposals__col-qty">Qtd</th>
                                                        <th scope="col" class="deal-proposals__col-money">Valor unit.</th>
                                                        <th scope="col" class="deal-proposals__col-total">Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($aprovacao->itens as $item): ?>
                                                        <?php if (!$item instanceof \App\Models\PropostaItem) {
                                                            continue;
                                                        } ?>
                                                        <tr>
                                                            <td><?= e($item->descricao) ?></td>
                                                            <td><?= e($item->quantidadeFormatada()) ?></td>
                                                            <td><?= e($item->valorUnitarioFormatado()) ?></td>
                                                            <td><?= e($item->totalFormatado()) ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <p class="approval-dialog__description-text"><?= nl2br(e($aprovacao->descricao)) ?></p>
                                    <?php endif; ?>

                                    <dl class="deal-proposals__summary deal-proposals__summary--history">
                                        <div>
                                            <dt>Subtotal</dt>
                                            <dd><?= e($aprovacao->subtotalFormatado()) ?></dd>
                                        </div>
                                        <?php if ($aprovacao->descontoPercentual > 0): ?>
                                            <div>
                                                <dt>Desconto</dt>
                                                <dd><?= e(number_format($aprovacao->descontoPercentual, 0, ',', '.')) ?>% · <?= e($aprovacao->descontoFormatado()) ?></dd>
                                            </div>
                                        <?php endif; ?>
                                        <div class="deal-proposals__summary-total">
                                            <dt>Total da proposta</dt>
                                            <dd><?= e($aprovacao->totalFormatado()) ?></dd>
                                        </div>
                                    </dl>

                                    <div class="approval-dialog__section-head approval-dialog__section-head--internal">
                                        <h3>Controle interno</h3>
                                        <span class="deal-proposals__tag deal-proposals__tag--internal">Não vai para o cliente</span>
                                    </div>

                                    <dl class="deal-proposals__summary deal-proposals__summary--history deal-proposals__summary--internal">
                                        <div>
                                            <dt>Custo estimado</dt>
                                            <dd><?= e($aprovacao->custoFormatado()) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Margem estimada</dt>
                                            <dd><?= e($aprovacao->margemFormatada()) ?></dd>
                                        </div>
                                    </dl>

                                    <dl class="approval-dialog__facts">
                                        <div>
                                            <dt>Solicitante</dt>
                                            <dd><?= e($aprovacao->solicitanteCompleto()) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Solicitada em</dt>
                                            <dd><?= e(datetime_br($aprovacao->aprovacaoSolicitadaEm?->format('Y-m-d H:i:s'))) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Condição de pagamento</dt>
                                            <dd><?= e($aprovacao->condicaoPagamento ?? 'Não informada') ?></dd>
                                        </div>
                                        <div>
                                            <dt>Registrada por</dt>
                                            <dd><?= e($aprovacao->autorCompleto()) ?></dd>
                                        </div>
                                    </dl>

                                    <?php if ($aprovacao->itens !== []): ?>
                                        <div class="approval-dialog__description">
                                            <p class="approval-dialog__label">Descrição da proposta</p>
                                            <p><?= nl2br(e($aprovacao->descricao)) ?></p>
                                        </div>
                                    <?php endif; ?>

                                    <div class="approval-dialog__reason" data-approval-reason-wrap hidden>
                                        <label for="approval-reason-<?= e((string) $aprovacao->id) ?>">Motivo da recusa</label>
                                        <textarea
                                            id="approval-reason-<?= e((string) $aprovacao->id) ?>"
                                            name="motivo"
                                            rows="3"
                                            maxlength="500"
                                            placeholder="Descreva o motivo para notificar o convidado."
                                            data-approval-reason
                                        ></textarea>
                                        <p class="approval-dialog__error" role="alert" data-approval-error="motivo" hidden></p>
                                    </div>

                                    <p class="approval-dialog__error" role="alert" data-approval-error="geral" hidden></p>
                                </div>

                                <footer class="clients-dialog__actions approval-dialog__actions">
                                    <button class="btn btn--ghost" type="button" data-approval-close>Cancelar</button>
                                    <button class="btn btn--ghost approval-dialog__btn--danger" type="button" data-approval-reject>Recusar</button>
                                    <button
                                        class="btn btn--danger approval-dialog__btn--danger"
                                        type="submit"
                                        name="acao"
                                        value="recusar"
                                        data-approval-reject-confirm
                                        hidden
                                    >Confirmar recusa</button>
                                    <button class="btn btn--primary" type="submit" name="acao" value="aprovar" data-approval-approve>
                                        Aprovar
                                    </button>
                                </footer>
                            </form>
                        </dialog>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
