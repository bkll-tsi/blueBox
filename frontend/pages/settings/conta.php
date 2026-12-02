<?php

declare(strict_types=1);

use App\DTO\SeatUsage;
use App\Models\Conta;
use App\Models\PorteHistorico;
use App\Services\SeatService;
use App\Support\Cnpj;
use App\Support\Enums;

/**
 * Dados da conta, status, plano e alteração de porte.
 *
 * @var Conta $conta
 * @var SeatUsage $uso
 * @var array<int, PorteHistorico> $historico
 * @var array<string, string> $errors
 * @var array<string, string> $form
 */
$errors = is_array($errors ?? null) ? $errors : [];
$form = is_array($form ?? null) ? $form : [];
$historico = is_array($historico ?? null) ? $historico : [];
$agora = new DateTimeImmutable();

$statusMeta = match ($conta->statusConta->value) {
    'trial' => ['label' => 'Trial', 'classe' => 'account-badge--trial'],
    'ativo' => ['label' => 'Ativo', 'classe' => 'account-badge--active'],
    'bloqueado' => ['label' => 'Bloqueado', 'classe' => 'account-badge--blocked'],
    default => ['label' => 'Excluído', 'classe' => 'account-badge--deleted'],
};

$porteNomes = [
    'MEI' => 'MEI — Microempreendedor individual',
    'ME' => 'ME — Microempresa',
    'EPP' => 'EPP — Empresa de pequeno porte',
];

$planoNomes = [
    'mei' => 'Plano MEI',
    'me' => 'Plano ME',
    'epp' => 'Plano EPP',
];

$porteAtual = $porteNomes[$conta->porte] ?? $conta->porte;
$ramoLabel = Enums::ramoLabel($conta->ramoAtividade);
$planoAtual = $conta->statusConta->isTrial()
    ? '—'
    : ($planoNomes[(string) $conta->planoCodigo] ?? '—');
$planoCard = $conta->statusConta->isTrial()
    ? 'Nenhum plano contratado durante o teste'
    : ($planoNomes[(string) $conta->planoCodigo] ?? 'Plano não registrado');

$trialFim = $conta->trialFim;
$trialRestante = '';
if ($trialFim !== null && $conta->statusConta->isTrial()) {
    $dias = (int) ceil(($trialFim->getTimestamp() - $agora->getTimestamp()) / 86400);
    $trialRestante = $dias > 0
        ? 'Restam ' . $dias . ' dia' . ($dias === 1 ? '' : 's')
        : 'Trial encerrado';
}

$somenteLeitura = $conta->statusConta->isExcluido();
$podeAlterarPorte = ($conta->statusConta->isTrial() || $conta->statusConta->isAtivo()) && !$somenteLeitura;
$limites = [];
foreach (Enums::portes() as $porte) {
    $limites[$porte] = SeatService::limitePorPorte($porte, $conta->ramoAtividade);
}
$portesDisponiveis = array_values(array_filter(
    Enums::portes(),
    static fn (string $porte): bool => $porte !== $conta->porte
));

$erroGeral = (string) ($errors['geral'] ?? $errors['limite'] ?? $errors['revalidacao'] ?? '');
$erroPorte = (string) ($errors['porte'] ?? '');
$temErroPorte = $errors !== [] && array_intersect_key(
    $errors,
    array_flip(['porte', 'revalidacao', 'limite', 'geral'])
) !== [];

$assuntoContratacao = rawurlencode('Contratação do Blue Box — ' . $conta->nomeEmpresa);
$linkContratacao = 'mailto:comercial@bluebox.com.br?subject=' . $assuntoContratacao;
?>
<link rel="stylesheet" href="<?= e(asset('css/account.css')) ?>">

<div
    class="account-page"
    data-account
    data-porte-open-on-load="<?= $temErroPorte ? '1' : '0' ?>"
>
    <div class="page-head">
        <p class="page-eyebrow">Configurações</p>
        <h1 class="page-title">Dados da conta</h1>
        <p class="page-subtitle">
            Consulte o status do seu acesso, mantenha os dados da empresa corretos e altere o porte
            com a revalidação exigida.
        </p>
    </div>

    <?php if ($erroGeral !== ''): ?>
        <div class="alert alert--error page-alert" role="alert"><?= e($erroGeral) ?></div>
    <?php endif; ?>

    <div class="account-layout">
        <aside class="account-side" aria-label="Status e plano da conta">
            <section class="panel-card account-status" aria-labelledby="account-status-titulo">
                <div class="section-head">
                    <h2 id="account-status-titulo" class="section-title">Status da conta</h2>
                    <span class="account-badge <?= e($statusMeta['classe']) ?>">
                        <?= e($statusMeta['label']) ?>
                    </span>
                </div>

                <dl class="account-facts">
                    <div class="account-fact">
                        <dt>Fim do trial</dt>
                        <dd>
                            <?php if ($trialFim !== null): ?>
                                <?= e($trialFim->format('d/m/Y H:i')) ?>
                                <?php if ($trialRestante !== ''): ?>
                                    <small><?= e($trialRestante) ?></small>
                                <?php endif; ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </dd>
                    </div>

                    <div class="account-fact">
                        <dt>Plano atual</dt>
                        <dd><?= e($planoAtual) ?></dd>
                    </div>

                    <div class="account-fact">
                        <dt>Limite de vagas</dt>
                        <dd>
                            <?= e((string) $uso->limite) ?>
                            <small>
                                <?= e((string) $uso->total) ?> em uso
                                (<?= e((string) $uso->ativos) ?> ativo(s),
                                <?= e((string) $uso->pendentes) ?> convite(s))
                            </small>
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="panel-card account-plan" aria-labelledby="account-plan-titulo">
                <p class="page-eyebrow">Plano e contratação</p>
                <h2 id="account-plan-titulo" class="section-title"><?= e($planoCard) ?></h2>

                <dl class="account-facts">
                    <div class="account-fact">
                        <dt>Limite do porte</dt>
                        <dd><?= e((string) $uso->limite) ?> colaborador(es)</dd>
                    </div>

                    <div class="account-fact">
                        <dt>Fim do trial</dt>
                        <dd><?= $trialFim !== null ? e($trialFim->format('d/m/Y H:i')) : '—' ?></dd>
                    </div>
                </dl>

                <p class="panel-card__note">
                    Não há cobrança ou checkout nesta tela. A contratação é feita com o time
                    comercial e a ativação é registrada pelo Blue Box.
                </p>

                <a class="btn btn--primary btn--block account-plan__cta" href="<?= e($linkContratacao) ?>">
                    Falar sobre contratação
                </a>
            </section>
        </aside>

        <div class="account-main">
            <section class="panel-card" aria-labelledby="account-dados-titulo">
                <div class="section-head">
                    <h2 id="account-dados-titulo" class="section-title">Dados cadastrais</h2>
                    <span class="section-hint">O CNPJ é salvo sem máscara.</span>
                </div>

                <form
                    method="post"
                    action="<?= e(url('/configuracoes/conta')) ?>"
                    class="account-form"
                    data-account-form
                    data-original-cnpj="<?= e(Cnpj::onlyDigits($conta->cnpj)) ?>"
                >
                    <?= csrf_field() ?>

                    <div class="form-grid">
                        <div class="field<?= has_error($errors, 'nome_empresa') ? ' field--error' : '' ?>">
                            <label for="account-nome">Nome da empresa</label>
                            <input
                                id="account-nome"
                                name="nome_empresa"
                                type="text"
                                value="<?= e($form['nome_empresa'] ?? '') ?>"
                                maxlength="160"
                                autocomplete="organization"
                                required
                                <?= $somenteLeitura ? 'disabled' : '' ?>
                                <?= has_error($errors, 'nome_empresa') ? 'aria-invalid="true" aria-describedby="account-nome-erro"' : '' ?>
                            >
                            <?php if (has_error($errors, 'nome_empresa')): ?>
                                <p class="field__error" id="account-nome-erro"><?= e(error_for($errors, 'nome_empresa')) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="field<?= has_error($errors, 'cnpj') ? ' field--error' : '' ?>">
                            <label for="account-cnpj">CNPJ</label>
                            <input
                                id="account-cnpj"
                                name="cnpj"
                                type="text"
                                value="<?= e($form['cnpj'] ?? '') ?>"
                                maxlength="18"
                                inputmode="numeric"
                                autocomplete="off"
                                placeholder="00.000.000/0000-00"
                                data-mask="cnpj"
                                required
                                <?= $somenteLeitura ? 'disabled' : '' ?>
                                <?= has_error($errors, 'cnpj') ? 'aria-invalid="true" aria-describedby="account-cnpj-erro"' : '' ?>
                            >
                            <?php if (has_error($errors, 'cnpj')): ?>
                                <p class="field__error" id="account-cnpj-erro"><?= e(error_for($errors, 'cnpj')) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="field<?= has_error($errors, 'segmento') ? ' field--error' : '' ?>">
                        <label for="account-segmento">Segmento</label>
                        <input
                            id="account-segmento"
                            name="segmento"
                            type="text"
                            value="<?= e($form['segmento'] ?? '') ?>"
                            maxlength="80"
                            placeholder="Ex.: Design gráfico"
                            required
                            <?= $somenteLeitura ? 'disabled' : '' ?>
                            <?= has_error($errors, 'segmento') ? 'aria-invalid="true" aria-describedby="account-segmento-erro"' : '' ?>
                        >
                        <?php if (has_error($errors, 'segmento')): ?>
                            <p class="field__error" id="account-segmento-erro"><?= e(error_for($errors, 'segmento')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-grid form-grid--city">
                        <div class="field<?= has_error($errors, 'cidade') ? ' field--error' : '' ?>">
                            <label for="account-cidade">Cidade</label>
                            <input
                                id="account-cidade"
                                name="cidade"
                                type="text"
                                value="<?= e($form['cidade'] ?? '') ?>"
                                maxlength="120"
                                autocomplete="address-level2"
                                required
                                <?= $somenteLeitura ? 'disabled' : '' ?>
                                <?= has_error($errors, 'cidade') ? 'aria-invalid="true" aria-describedby="account-cidade-erro"' : '' ?>
                            >
                            <?php if (has_error($errors, 'cidade')): ?>
                                <p class="field__error" id="account-cidade-erro"><?= e(error_for($errors, 'cidade')) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="field<?= has_error($errors, 'uf') ? ' field--error' : '' ?>">
                            <label for="account-uf">UF</label>
                            <select
                                id="account-uf"
                                name="uf"
                                required
                                <?= $somenteLeitura ? 'disabled' : '' ?>
                                <?= has_error($errors, 'uf') ? 'aria-invalid="true" aria-describedby="account-uf-erro"' : '' ?>
                            >
                                <option value="">—</option>
                                <?php foreach (Enums::ufs() as $uf): ?>
                                    <option value="<?= e($uf) ?>" <?= ($form['uf'] ?? '') === $uf ? 'selected' : '' ?>>
                                        <?= e($uf) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (has_error($errors, 'uf')): ?>
                                <p class="field__error" id="account-uf-erro"><?= e(error_for($errors, 'uf')) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($somenteLeitura): ?>
                        <p class="account-notice" role="status">
                            Esta conta está excluída e não permite alterações cadastrais.
                        </p>
                    <?php else: ?>
                        <div class="account-form__actions">
                            <button class="btn btn--primary" type="submit">Salvar dados</button>
                        </div>
                    <?php endif; ?>
                </form>
            </section>

            <section class="panel-card account-porte" aria-labelledby="account-porte-titulo">
                <div class="section-head">
                    <h2 id="account-porte-titulo" class="section-title">Porte da empresa</h2>
                    <span class="section-hint">Alteração exige revalidação</span>
                </div>

                <dl class="account-facts account-facts--inline">
                    <div class="account-fact">
                        <dt>Porte atual</dt>
                        <dd><?= e($porteAtual) ?></dd>
                    </div>
                    <div class="account-fact">
                        <dt>Ramo</dt>
                        <dd><?= e($ramoLabel) ?></dd>
                    </div>
                    <div class="account-fact">
                        <dt>Limite atual</dt>
                        <dd><?= e((string) $uso->limite) ?> colaborador(es)</dd>
                    </div>
                </dl>

                <p class="panel-card__note">
                    O porte não é editável no formulário comum. Ele define o limite de colaboradores
                    e só muda pelo fluxo com as três revalidações.
                </p>

                <?php if ($podeAlterarPorte): ?>
                    <button class="btn btn--ghost account-porte__open" type="button" data-porte-open>
                        Alterar porte
                    </button>
                <?php else: ?>
                    <p class="account-notice" role="status">
                        Regularize o plano da conta para alterar o porte.
                    </p>
                <?php endif; ?>
            </section>

            <section class="panel-card account-history" aria-labelledby="account-historico-titulo">
                <div class="section-head">
                    <h2 id="account-historico-titulo" class="section-title">Histórico de porte</h2>
                    <span class="section-hint">Registrado na mesma operação da alteração</span>
                </div>

                <?php if ($historico === []): ?>
                    <p class="panel-card__note">Nenhuma alteração de porte registrada.</p>
                <?php else: ?>
                    <div class="account-history__wrap" role="region" aria-label="Histórico de alterações de porte" tabindex="0">
                        <table class="account-history__table">
                            <thead>
                                <tr>
                                    <th scope="col">Data da revalidação</th>
                                    <th scope="col">Alteração</th>
                                    <th scope="col">Equipe no momento</th>
                                    <th scope="col">Autor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($historico as $registro): ?>
                                    <tr>
                                        <td><?= e($registro->dadosRevalidadosEm->format('d/m/Y H:i')) ?></td>
                                        <td>
                                            <span class="account-history__change">
                                                <?= e($registro->porteAnterior) ?>
                                                <span aria-hidden="true">→</span>
                                                <strong><?= e($registro->porteNovo) ?></strong>
                                            </span>
                                        </td>
                                        <td>
                                            <?= e((string) $registro->usuariosAtivos) ?> ativo(s)
                                            <span aria-hidden="true">·</span>
                                            <?= e((string) $registro->convitesPendentes) ?> convite(s)
                                        </td>
                                        <td><?= e($registro->alteradoPorNome ?? '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>

    <?php
    $partialExclusao = BASE_PATH . '/frontend/components/settings/account-deletion.php';
    if (is_file($partialExclusao)) {
        require $partialExclusao;
    }
    ?>

    <dialog class="account-dialog" data-porte-dialog aria-labelledby="account-porte-dialog-titulo">
        <form
            method="post"
            action="<?= e(url('/configuracoes/conta/porte')) ?>"
            class="account-dialog__form"
            data-porte-form
            data-uso-total="<?= e((string) $uso->total) ?>"
        >
            <?= csrf_field() ?>

            <div class="account-dialog__head">
                <div>
                    <p class="page-eyebrow">Revalidação obrigatória</p>
                    <h2 id="account-porte-dialog-titulo" class="account-dialog__title">Alterar porte</h2>
                </div>
                <button class="account-dialog__close" type="button" data-porte-close aria-label="Fechar">
                    <span aria-hidden="true">×</span>
                </button>
            </div>

            <p class="account-dialog__intro">
                Ao mudar o porte, os dados e parâmetros abaixo precisam ser revalidados. O novo
                limite de colaboradores é recalculado pelo porte e pelo ramo da empresa.
            </p>

            <fieldset class="account-fieldset">
                <legend>Confirme as três revalidações</legend>

                <label class="check">
                    <input type="checkbox" name="revalida_dados" value="1" required data-porte-check>
                    <span>Confiro os dados cadastrais e fiscais da empresa.</span>
                </label>

                <label class="check">
                    <input type="checkbox" name="revalida_fiscal" value="1" required data-porte-check>
                    <span>Confiro a emissão de notas fiscais.</span>
                </label>

                <label class="check">
                    <input type="checkbox" name="revalida_faturamento" value="1" required data-porte-check>
                    <span>Confiro os parâmetros de faturamento.</span>
                </label>
            </fieldset>

            <div class="field">
                <label for="account-porte-novo">Novo porte</label>
                <select id="account-porte-novo" name="porte" required data-porte-select>
                    <option value="">Selecione</option>
                    <?php foreach ($portesDisponiveis as $porte): ?>
                        <option value="<?= e($porte) ?>" data-limite="<?= e((string) $limites[$porte]) ?>">
                            <?= e($porteNomes[$porte] ?? $porte) ?> — <?= e((string) $limites[$porte]) ?> vaga(s)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="account-porte-summary" aria-live="polite">
                <p class="account-porte-summary__line" data-porte-limit>
                    Novo limite: — colaborador(es)
                </p>
                <p class="account-porte-summary__note">
                    Equipe atual: <?= e((string) $uso->total) ?>
                    (<?= e((string) $uso->ativos) ?> ativo(s) e
                    <?= e((string) $uso->pendentes) ?> convite(s) pendente(s)).
                </p>
                <p class="account-porte-summary__warning" role="alert" data-porte-warning hidden></p>
            </div>

            <?php if ($erroPorte !== '' || isset($errors['revalidacao']) || isset($errors['limite'])): ?>
                <div class="alert alert--error" role="alert">
                    <?= e($erroPorte !== '' ? $erroPorte : (string) ($errors['revalidacao'] ?? $errors['limite'])) ?>
                </div>
            <?php endif; ?>

            <div class="account-dialog__actions">
                <button class="btn btn--ghost" type="button" data-porte-close>Cancelar</button>
                <button class="btn btn--primary" type="submit" data-porte-submit disabled>
                    Confirmar alteração
                </button>
            </div>
        </form>
    </dialog>

    <noscript>
        <section class="panel-card account-porte-fallback" aria-labelledby="account-porte-fallback-titulo">
            <h2 id="account-porte-fallback-titulo" class="section-title">Alterar porte</h2>
            <p class="panel-card__note">
                Formulário sem JavaScript. Marque as três revalidações e escolha o novo porte.
                Limites do ramo <?= e($ramoLabel) ?>:
                <?php foreach ($limites as $porte => $limite): ?>
                    <?= e($porte) ?> = <?= e((string) $limite) ?>;
                <?php endforeach; ?>
            </p>

            <form method="post" action="<?= e(url('/configuracoes/conta/porte')) ?>" class="account-form">
                <?= csrf_field() ?>

                <fieldset class="account-fieldset">
                    <legend>Confirme as três revalidações</legend>

                    <label class="check">
                        <input type="checkbox" name="revalida_dados" value="1" required>
                        <span>Confiro os dados cadastrais e fiscais da empresa.</span>
                    </label>

                    <label class="check">
                        <input type="checkbox" name="revalida_fiscal" value="1" required>
                        <span>Confiro a emissão de notas fiscais.</span>
                    </label>

                    <label class="check">
                        <input type="checkbox" name="revalida_faturamento" value="1" required>
                        <span>Confiro os parâmetros de faturamento.</span>
                    </label>
                </fieldset>

                <div class="field">
                    <label for="account-porte-fallback-select">Novo porte</label>
                    <select id="account-porte-fallback-select" name="porte" required>
                        <option value="">Selecione</option>
                        <?php foreach ($portesDisponiveis as $porte): ?>
                            <option value="<?= e($porte) ?>">
                                <?= e($porteNomes[$porte] ?? $porte) ?> — <?= e((string) $limites[$porte]) ?> vaga(s)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($erroPorte !== '' || isset($errors['revalidacao']) || isset($errors['limite'])): ?>
                    <div class="alert alert--error" role="alert">
                        <?= e($erroPorte !== '' ? $erroPorte : (string) ($errors['revalidacao'] ?? $errors['limite'])) ?>
                    </div>
                <?php endif; ?>

                <div class="account-form__actions">
                    <button class="btn btn--primary" type="submit">Confirmar alteração</button>
                </div>
            </form>
        </section>
    </noscript>
</div>

<script type="module" src="<?= e(asset('js/modules/account.js')) ?>"></script>
