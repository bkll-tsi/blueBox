<?php

declare(strict_types=1);

?>
<div
    class="lp-visual"
    role="img"
    aria-label="Prévia do painel de gestão do BlueBox, com faturamento do mês, gráfico semanal, negócios por etapa, meta e previsão ponderada."
>
    <div class="lp-visual__stage" aria-hidden="true">
        <div class="lp-visual__panel">
            <span class="lp-visual__orb lp-visual__orb--one"></span>
            <span class="lp-visual__orb lp-visual__orb--two"></span>

            <div class="lp-dash">
                <div class="lp-dash__head">
                    <p class="lp-dash__title">Painel de gestão</p>
                    <span class="lp-dash__pill">Hoje</span>
                </div>

                <div class="lp-dash__kpis">
                    <div class="lp-dash__kpi">
                        <span class="lp-dash__label">Faturamento do mês</span>
                        <strong class="lp-dash__value">R$300.000,00</strong>
                        <span class="lp-dash__delta">+12% vs. mês anterior</span>
                    </div>
                    <div class="lp-dash__kpi">
                        <span class="lp-dash__label">Concluídos este mês</span>
                        <strong class="lp-dash__value">8</strong>
                        <span class="lp-dash__delta">+3 esta semana</span>
                    </div>
                </div>

                <div class="lp-dash__chart">
                    <div class="lp-dash__section-head">
                        <p class="lp-dash__section-title">Faturamento semanal</p>
                        <span class="lp-dash__goal-pill">72% da meta</span>
                    </div>
                    <div class="lp-dash__plot">
                        <div class="lp-dash__target"><span>Meta 104k</span></div>
                        <div class="lp-dash__bars">
                            <div class="lp-dash__bar-group">
                                <span class="lp-dash__bar-value">62k</span>
                                <span class="lp-dash__bar lp-dash__bar--1"></span>
                                <span class="lp-dash__bar-label">S1</span>
                            </div>
                            <div class="lp-dash__bar-group">
                                <span class="lp-dash__bar-value">85k</span>
                                <span class="lp-dash__bar lp-dash__bar--2"></span>
                                <span class="lp-dash__bar-label">S2</span>
                            </div>
                            <div class="lp-dash__bar-group">
                                <span class="lp-dash__bar-value">73k</span>
                                <span class="lp-dash__bar lp-dash__bar--3"></span>
                                <span class="lp-dash__bar-label">S3</span>
                            </div>
                            <div class="lp-dash__bar-group">
                                <span class="lp-dash__bar-value">80k</span>
                                <span class="lp-dash__bar lp-dash__bar--4"></span>
                                <span class="lp-dash__bar-label">S4</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lp-dash__funnel">
                    <div class="lp-dash__section-head">
                        <p class="lp-dash__section-title">Negócios por etapa</p>
                        <span class="lp-dash__caption">8 ganhos no mês</span>
                    </div>
                    <div class="lp-dash__stages">
                        <div class="lp-dash__stage">
                            <div class="lp-dash__stage-head">
                                <span>Prospecção</span>
                                <strong>3</strong>
                            </div>
                            <span class="lp-dash__track"><i class="lp-dash__fill lp-dash__fill--1"></i></span>
                        </div>
                        <div class="lp-dash__stage">
                            <div class="lp-dash__stage-head">
                                <span>Proposta enviada</span>
                                <strong>2</strong>
                            </div>
                            <span class="lp-dash__track"><i class="lp-dash__fill lp-dash__fill--2"></i></span>
                        </div>
                        <div class="lp-dash__stage">
                            <div class="lp-dash__stage-head">
                                <span>Reunião agendada</span>
                                <strong>2</strong>
                            </div>
                            <span class="lp-dash__track"><i class="lp-dash__fill lp-dash__fill--3"></i></span>
                        </div>
                        <div class="lp-dash__stage">
                            <div class="lp-dash__stage-head">
                                <span>Fechamento</span>
                                <strong>1</strong>
                            </div>
                            <span class="lp-dash__track"><i class="lp-dash__fill lp-dash__fill--4"></i></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lp-visual__metrics">
                <p class="lp-visual__eyebrow">Inteligência comercial</p>
                <div class="lp-visual__metric-grid">
                    <div class="lp-visual__metric">
                        <strong>32%</strong>
                        <span>taxa de conversão</span>
                    </div>
                    <div class="lp-visual__metric">
                        <strong>24 dias</strong>
                        <span>ciclo médio de venda</span>
                    </div>
                    <div class="lp-visual__metric">
                        <strong>R$44,8k</strong>
                        <span>ticket médio</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="lp-float lp-float--goal">
            <div class="lp-ring"><span>72%</span></div>
            <div class="lp-float__block">
                <span class="lp-float__label">Meta do mês</span>
                <strong class="lp-float__value">R$300.000</strong>
                <span class="lp-float__hint">faltam R$16.000</span>
            </div>
            <span class="lp-float__divider"></span>
            <div class="lp-float__block">
                <span class="lp-float__label">Previsão ponderada</span>
                <strong class="lp-float__value">R$372.685</strong>
                <span class="lp-float__hint lp-float__hint--up">+R$72.685 acima da meta</span>
            </div>
        </div>

        <div class="lp-float lp-float--deal">
            <span class="lp-float__check">
                <?php $icon = 'check'; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
            </span>
            <span class="lp-float__deal-copy">
                <span class="lp-float__label">Negócio ganho</span>
                <strong class="lp-float__deal-value">+ R$12.000</strong>
            </span>
            <span class="lp-float__close">
                <?php $icon = 'x'; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
            </span>
        </div>
    </div>
</div>
