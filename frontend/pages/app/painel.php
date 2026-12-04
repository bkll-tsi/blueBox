<?php

declare(strict_types=1);

use App\DTO\DashboardActivity;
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
$primeiroNome = $usuario->nome !== '' ? $usuario->nome : 'por aqui';
$conta = $usuario->conta;
$admin = $dashboard->admin;
$aprovacoes = $aprovacoes ?? [];

$meses = [
    1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril',
    5 => 'maio', 6 => 'junho', 7 => 'julho', 8 => 'agosto',
    9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
];
$hoje = new DateTimeImmutable('today');
$dataLabel = $hoje->format('d') . ' de ' . $meses[(int) $hoje->format('n')] . ' de ' . $hoje->format('Y');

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
$atrasadasCount = count(array_filter(
    $dashboard->atividades,
    static fn (DashboardActivity $atividade): bool => $atividade->atrasada
));

if ($atividadesCount === 0) {
    $resumoDia = 'Nenhuma atividade para hoje.';
} else {
    $resumoDia = $atividadesCount === 1
        ? 'Você tem 1 atividade para hoje.'
        : 'Você tem ' . $atividadesCount . ' atividades para hoje.';

    if ($atrasadasCount > 0) {
        $resumoDia .= ' ' . ($atrasadasCount === 1 ? '1 está atrasada.' : $atrasadasCount . ' estão atrasadas.');
    }
}

$formatarMoeda = static fn (?int $centavos): string => $centavos === null ? '—' : Money::format($centavos);
$formatarPercentual = static fn (?float $valor): string => $valor === null
    ? '—'
    : number_format($valor, 1, ',', '.') . '%';

$linkRelatorios = $modulos['relatorios'] ? '/relatorios' : null;
$linkFunil = $modulos['funil'] ? '/funil' : null;
$linkExecucoes = $modulos['execucoes'] ? '/servicos/execucao' : null;

$kpis = [];

if ($admin) {
    $kpis[] = [
        'label' => 'Faturamento do mês',
        'value' => $formatarMoeda($dashboard->faturamentoCentavos),
        'icon' => 'chart',
        'hint' => 'Negócios ganhos em ' . $dashboard->periodoLabel,
        'href' => $linkRelatorios,
    ];
}

$kpis[] = [
    'label' => 'Negócios ganhos',
    'value' => (string) $dashboard->ganhosMes,
    'icon' => 'check',
    'hint' => 'Ganhos em ' . $dashboard->periodoLabel,
    'href' => $linkRelatorios,
];

$kpis[] = [
    'label' => 'Novos leads',
    'value' => (string) $dashboard->novosLeadsMes,
    'icon' => 'users',
    'hint' => 'Criados em ' . $dashboard->periodoLabel,
    'href' => $linkFunil,
];

if ($admin) {
    $kpis[] = [
        'label' => 'Conversão',
        'value' => $formatarPercentual($dashboard->conversao),
        'icon' => 'target',
        'hint' => 'Ganhos ÷ (ganhos + perdidos)',
        'href' => $linkRelatorios,
    ];

    $kpis[] = [
        'label' => 'Ticket médio',
        'value' => $formatarMoeda($dashboard->ticketMedioCentavos),
        'icon' => 'chart',
        'hint' => 'Faturamento ÷ negócios ganhos',
        'href' => $linkRelatorios,
    ];

    $kpis[] = [
        'label' => 'Previsão ponderada',
        'value' => $formatarMoeda($dashboard->previsaoCentavos),
        'icon' => 'spark',
        'hint' => 'Negócios abertos com previsão no mês',
        'href' => $linkFunil,
    ];
}

$kpis[] = [
    'label' => 'Serviços em execução',
    'value' => (string) $dashboard->execucoesAtivas,
    'icon' => 'briefcase',
    'hint' => 'Em execução ou pausados',
    'href' => $linkExecucoes,
];

$kpis[] = [
    'label' => 'Concluídos no mês',
    'value' => (string) $dashboard->concluidosMes,
    'icon' => 'check',
    'hint' => 'Serviços concluídos em ' . $dashboard->periodoLabel,
    'href' => $linkExecucoes,
];

$temInteligencia = $dashboard->parados > 0
    || $dashboard->fechamentosProximos > 0
    || $dashboard->motivosPerda !== [];

$renderKpi = static function (array $kpi): void {
    $label = (string) $kpi['label'];
    $value = (string) $kpi['value'];
    $icon = (string) $kpi['icon'];
    $hint = is_string($kpi['hint'] ?? null) ? $kpi['hint'] : null;
    $href = is_string($kpi['href'] ?? null) ? $kpi['href'] : null;
    $trend = null;

    if (is_file(BASE_PATH . '/frontend/components/ui/kpi-card.php')) {
        require BASE_PATH . '/frontend/components/ui/kpi-card.php';

        return;
    }

    $tag = $href !== null ? 'a' : 'article';
    $attributes = $href !== null ? ' href="' . e(url($href)) . '"' : '';
    ?>
    <<?= $tag ?> class="kpi-card"<?= $attributes ?>>
        <span class="kpi-card__icon">
            <?php require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
        </span>
        <span class="kpi-card__label"><?= e($label) ?></span>
        <span class="kpi-card__value"><?= e($value) ?></span>
        <?php if ($hint !== null): ?>
            <span class="kpi-card__hint"><?= e($hint) ?></span>
        <?php endif; ?>
    </<?= $tag ?>>
    <?php
};

$renderEmpty = static function (
    string $title,
    string $description,
    string $icon,
    ?string $ctaLabel = null,
    ?string $ctaUrl = null,
    ?string $ctaHint = null
): void {
    if (is_file(BASE_PATH . '/frontend/components/ui/empty-state.php')) {
        require BASE_PATH . '/frontend/components/ui/empty-state.php';

        return;
    }
    ?>
    <div class="empty-state">
        <span class="empty-state__icon">
            <?php require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
        </span>
        <h3 class="empty-state__title"><?= e($title) ?></h3>
        <?php if ($description !== ''): ?>
            <p class="empty-state__text"><?= e($description) ?></p>
        <?php endif; ?>
        <?php if ($ctaLabel !== null && $ctaUrl !== null): ?>
            <a class="btn btn--ghost empty-state__cta" href="<?= e(url($ctaUrl)) ?>"><?= e($ctaLabel) ?></a>
        <?php elseif ($ctaLabel !== null && $ctaHint !== null): ?>
            <span class="btn btn--ghost empty-state__cta is-disabled" aria-disabled="true" title="<?= e($ctaHint) ?>"><?= e($ctaLabel) ?></span>
        <?php endif; ?>
    </div>
    <?php
};
?>
<?php if ($aprovacoes !== []): ?>
    <link rel="stylesheet" href="<?= e(asset('css/clients.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/deal-proposals.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/proposal-approval.css')) ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>">
<div class="page-head">
    <p class="page-eyebrow"><?= e($dataLabel) ?> · <?= e(Navigation::contaStatusLabel($conta->statusConta->value)) ?></p>
    <h1 class="page-title">Olá, <?= e($primeiroNome) ?></h1>
    <p class="page-subtitle"><?= e($resumoDia) ?></p>
</div>

<?php if ($trialDias !== null): ?>
    <div class="alert alert--<?= $trialDias === 0 ? 'warning' : 'info' ?> page-alert" role="status">
        <?php if ($trialDias === 0): ?>
            <strong>Hoje é o último dia do seu teste gratuito.</strong> Ative seu plano para continuar usando o sistema.
        <?php else: ?>
            <strong>Teste gratuito:</strong> <?= e((string) $trialDias) ?> dia(s) restante(s) até <?= e($conta->trialFim?->format('d/m/Y') ?? '—') ?>.
        <?php endif; ?>
    </div>
<?php endif; ?>

<section class="page-section" aria-labelledby="atalhos-titulo">
    <div class="section-head">
        <h2 class="section-title" id="atalhos-titulo">Atalhos</h2>
        <span class="section-hint">Ações rápidas do dia a dia</span>
    </div>
    <div class="shortcut-row">
        <?php foreach ($atalhos as $atalho): ?>
            <?php if ($atalho['disponivel']): ?>
                <a class="btn btn--ghost shortcut" href="<?= e(url($atalho['path'])) ?>">
                    <?php $icon = $atalho['icon']; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                    <span><?= e($atalho['label']) ?></span>
                </a>
            <?php else: ?>
                <span class="btn btn--ghost shortcut is-disabled" aria-disabled="true" title="<?= e($atalho['hint']) ?>">
                    <?php $icon = $atalho['icon']; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                    <span><?= e($atalho['label']) ?></span>
                    <span class="badge badge--soon">em breve</span>
                </span>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</section>

<section class="page-section dashboard-kpis" aria-labelledby="indicadores-titulo">
    <div class="section-head">
        <h2 class="section-title" id="indicadores-titulo">Indicadores do mês</h2>
        <span class="section-hint"><?= e(ucfirst($dashboard->periodoLabel)) ?></span>
    </div>
    <div class="kpi-grid">
        <?php foreach ($kpis as $kpi): ?>
            <?php $renderKpi($kpi); ?>
        <?php endforeach; ?>
    </div>
</section>

<div class="dashboard-grid">
    <section class="panel-card dashboard-card" aria-labelledby="atividades-titulo">
        <div class="section-head dashboard-card__head">
            <h2 class="section-title" id="atividades-titulo">Atividades de hoje</h2>
            <span class="dashboard-card__meta">
                <?= e((string) $atividadesCount) ?> <?= $atividadesCount === 1 ? 'atividade' : 'atividades' ?>
                <?php if ($atrasadasCount > 0): ?>
                    · <?= e((string) $atrasadasCount) ?> <?= $atrasadasCount === 1 ? 'atrasada' : 'atrasadas' ?>
                <?php endif; ?>
            </span>
        </div>

        <?php if ($dashboard->atividades === []): ?>
            <?php $renderEmpty(
                'Nenhuma atividade para hoje',
                'Tarefas pendentes e negócios com previsão de fechamento para hoje aparecerão aqui.',
                'clock'
            ); ?>
        <?php else: ?>
            <ul class="dashboard-activities" aria-label="Atividades de hoje">
                <?php foreach ($dashboard->atividades as $atividade): ?>
                    <?php
                    $iconeAtividade = $atividade->tipo === DashboardActivity::TIPO_TAREFA ? 'clock' : 'funnel';
                    ?>
                    <li class="dashboard-activity">
                        <span class="dashboard-activity__icon dashboard-activity__icon--<?= e($atividade->tipo) ?>" aria-hidden="true">
                            <?php $icon = $iconeAtividade; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                        </span>
                        <a class="dashboard-activity__body" href="<?= e(url($atividade->url)) ?>">
                            <span class="dashboard-activity__title"><?= e($atividade->titulo) ?></span>
                            <?php if ($atividade->contexto !== ''): ?>
                                <span class="dashboard-activity__context"><?= e($atividade->contexto) ?></span>
                            <?php endif; ?>
                        </a>
                        <span class="dashboard-activity__time"><?= e($atividade->horario) ?></span>
                        <?php if ($atividade->atrasada): ?>
                            <span class="badge dashboard-activity__badge">Atrasada</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="panel-card dashboard-card dashboard-card--intel" aria-labelledby="inteligencia-titulo">
        <div class="section-head dashboard-card__head">
            <h2 class="section-title" id="inteligencia-titulo">Inteligência comercial</h2>
        </div>

        <?php if (!$temInteligencia): ?>
            <?php $renderEmpty(
                'Sem negócios parados',
                'Negócios parados, motivos de perda e fechamentos previstos aparecerão aqui.',
                'target'
            ); ?>
        <?php else: ?>
            <div class="dashboard-intel">
                <a class="dashboard-intel__row" href="<?= e(url($linkFunil ?? '/funil')) ?>">
                    <span class="dashboard-intel__label">Negócios parados</span>
                    <span class="dashboard-intel__value"><?= e((string) $dashboard->parados) ?></span>
                    <span class="dashboard-intel__hint">Sem evento há mais de 15 dias</span>
                </a>

                <a class="dashboard-intel__row" href="<?= e(url($linkFunil ?? '/funil')) ?>">
                    <span class="dashboard-intel__label">Fechamentos próximos</span>
                    <span class="dashboard-intel__value"><?= e((string) $dashboard->fechamentosProximos) ?></span>
                    <span class="dashboard-intel__hint">Previsão para os próximos 7 dias</span>
                </a>

                <div class="dashboard-intel__group">
                    <p class="dashboard-intel__group-title">Motivos de perda</p>
                    <p class="dashboard-intel__group-hint">Top 3 dos últimos 90 dias</p>

                    <?php if ($dashboard->motivosPerda === []): ?>
                        <p class="dashboard-intel__empty">Sem perdas registradas no período.</p>
                    <?php else: ?>
                        <ul class="dashboard-reasons">
                            <?php foreach ($dashboard->motivosPerda as $motivo): ?>
                                <?php if (!$motivo instanceof DashboardLossReason) {
                                    continue;
                                } ?>
                                <li class="dashboard-reasons__item">
                                    <span><?= e($motivo->motivo) ?></span>
                                    <strong><?= e((string) $motivo->total) ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php $linkMotivos = $linkRelatorios ?? $linkFunil; ?>
                    <?php if ($linkMotivos !== null): ?>
                        <a class="dashboard-intel__link" href="<?= e(url($linkMotivos)) ?>">
                            <?= $linkRelatorios !== null ? 'Ver relatórios →' : 'Ver funil →' ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php if ($aprovacoes !== []): ?>
    <section class="page-section" aria-labelledby="aprovacoes-titulo">
        <div class="section-head">
            <h2 class="section-title" id="aprovacoes-titulo">Aprovações de proposta</h2>
            <span class="section-hint"><?= e($admin ? 'Aprovações pendentes' : 'Atualizações de aprovação') ?></span>
        </div>

        <div class="panel-card">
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
