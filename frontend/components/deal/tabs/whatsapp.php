<?php

declare(strict_types=1);

use App\Models\Interacao;

/**
 * Aba WhatsApp do negócio (TASK-16).
 *
 * Estrutura alinhada ao frame "03b · Detalhe do negócio · WhatsApp": cabeçalho
 * do contato, painel grande com o histórico, linha de metadados e compositor
 * no rodapé. O conteúdo continua sendo um histórico manual: não há chat, campo
 * de mensagem, botão "enviar" nem estado de entrega.
 *
 * Em `fragmento`, imprime apenas os <li> da página para o "Carregar mais".
 * O resumo é sempre escapado com `e()`.
 *
 * @var int $negocioId
 * @var array<int, Interacao> $interacoes
 * @var array{nome:?string,telefone:?string} $contato
 * @var string $whatsappUrl
 * @var string $whatsappActionUrl
 * @var int $whatsappPagina
 * @var bool $whatsappTemMais
 * @var string $whatsappModo
 * @var array<string, string> $errors
 * @var array{resumo:string,data_interacao:string} $valores
 */

$whatsappUrl = $whatsappUrl ?? url('/funil/negocios/' . $negocioId . '/interacoes');
$whatsappActionUrl = $whatsappActionUrl ?? $whatsappUrl;
$whatsappPagina = (int) ($whatsappPagina ?? 1);
$whatsappTemMais = (bool) ($whatsappTemMais ?? false);
$whatsappModo = (string) ($whatsappModo ?? 'completo');
$interacoes = $interacoes ?? [];
$contato = $contato ?? ['nome' => null, 'telefone' => null];
$errors = $errors ?? [];
$valores = $valores ?? ['resumo' => '', 'data_interacao' => date('Y-m-d\TH:i')];
$erro = static fn (string $campo): string => error_for($errors, $campo);
$proximaPagina = $whatsappPagina + 1;

$contatoNome = trim((string) ($contato['nome'] ?? ''));
$contatoNome = $contatoNome === '' ? 'Cliente' : $contatoNome;
$partesContato = preg_split('/\s+/u', $contatoNome) ?: [];
$iniciaisContato = mb_strtoupper(
    (isset($partesContato[0]) ? mb_substr($partesContato[0], 0, 1, 'UTF-8') : '')
    . (isset($partesContato[1]) ? mb_substr($partesContato[1], 0, 1, 'UTF-8') : ''),
    'UTF-8'
);
$iniciaisContato = $iniciaisContato === '' ? '?' : $iniciaisContato;
$contatoTelefone = trim((string) ($contato['telefone'] ?? ''));
$contatoTelefoneDigitos = preg_replace('/\D+/', '', $contatoTelefone) ?? '';

if (strlen($contatoTelefoneDigitos) === 11) {
    $contatoTelefone = sprintf(
        '(%s) %s %s-%s',
        substr($contatoTelefoneDigitos, 0, 2),
        substr($contatoTelefoneDigitos, 2, 1),
        substr($contatoTelefoneDigitos, 3, 4),
        substr($contatoTelefoneDigitos, 7, 4)
    );
} elseif (strlen($contatoTelefoneDigitos) === 10) {
    $contatoTelefone = sprintf(
        '(%s) %s-%s',
        substr($contatoTelefoneDigitos, 0, 2),
        substr($contatoTelefoneDigitos, 2, 4),
        substr($contatoTelefoneDigitos, 6, 4)
    );
}

ob_start();

foreach ($interacoes as $interacao):
    if (!$interacao instanceof Interacao) {
        continue;
    }

    $dataHora = $interacao->dataHora();
    ?>
    <li class="deal-whatsapp__item" data-interaction-item>
        <article class="deal-whatsapp__entry">
            <p class="deal-whatsapp__resumo"><?= e($interacao->resumo) ?></p>
            <footer class="deal-whatsapp__entry-meta">
                <span class="deal-whatsapp__author">
                    <span class="deal-whatsapp__author-avatar" aria-hidden="true"><?= e($interacao->autorIniciais()) ?></span>
                    <?= e($interacao->autorCompleto()) ?>
                </span>
                <time
                    class="deal-whatsapp__date"
                    datetime="<?= e($interacao->dataInteracao?->format('c') ?? '') ?>"
                ><?= e(datetime_br($dataHora)) ?></time>
            </footer>
        </article>
    </li>
<?php endforeach;

$itensHtml = (string) ob_get_clean();

if ($whatsappModo === 'fragmento') {
    echo $itensHtml;
    echo '<span data-interaction-page data-tem-mais="' . ($whatsappTemMais ? '1' : '0') . '" hidden></span>';
    return;
}
?>
<link rel="stylesheet" href="<?= e(asset('css/deal-whatsapp.css')) ?>">

<section
    class="deal-whatsapp"
    id="whatsapp"
    data-interaction-root
    data-whatsapp-blocked="1"
    data-whatsapp-url="<?= e($whatsappUrl) ?>"
    aria-labelledby="deal-whatsapp-title"
    aria-disabled="true"
>
    <div class="deal-whatsapp__locked">
        <header class="deal-whatsapp__contact">
            <h2 class="sr-only" id="deal-whatsapp-title">WhatsApp</h2>
            <span class="deal-whatsapp__contact-avatar" aria-hidden="true"><?= e($iniciaisContato) ?></span>
            <div class="deal-whatsapp__contact-who">
                <p class="deal-whatsapp__contact-name"><?= e($contatoNome) ?></p>
                <p class="deal-whatsapp__contact-meta">
                    <?php if ($contatoTelefone !== ''): ?>
                        <?= e($contatoTelefone) ?> · registro manual
                    <?php else: ?>
                        Histórico manual de interações
                    <?php endif; ?>
                </p>
            </div>
            <span class="deal-whatsapp__contact-tag">Registro manual</span>
        </header>

        <div class="deal-whatsapp__panel" role="region" aria-label="Histórico de interações de WhatsApp">
            <?php if ($interacoes === []): ?>
                <div class="deal-whatsapp__empty">
                    <p>Nenhuma interação registrada.</p>
                </div>
            <?php else: ?>
                <ol class="deal-whatsapp__timeline" aria-label="Interações de WhatsApp registradas" data-interaction-list>
                    <?= $itensHtml ?>
                </ol>
            <?php endif; ?>

            <div class="deal-whatsapp__more" data-interaction-more <?= $whatsappTemMais ? '' : 'hidden' ?>>
                <a
                    class="deal-whatsapp__more-link is-disabled"
                    role="link"
                    aria-disabled="true"
                    tabindex="-1"
                    data-pagina="<?= e((string) $proximaPagina) ?>"
                >Carregar mais</a>
            </div>
        </div>

        <p class="deal-whatsapp__development" role="status">
            Área em desenvolvimento. As interações desta aba estão temporariamente bloqueadas.
        </p>
    </div>

    <form
        class="deal-whatsapp__form"
        method="post"
        action="<?= e($whatsappActionUrl) ?>"
        data-interaction-form
        aria-disabled="true"
        inert
    >
        <?= csrf_field() ?>

        <div class="deal-whatsapp__quick">
            <button class="deal-whatsapp__quick-chip" type="button" disabled>Enviar proposta (PDF)</button>
            <button class="deal-whatsapp__quick-chip" type="button" disabled>Agendar visita</button>
            <button class="deal-whatsapp__quick-chip" type="button" disabled>Enviar documento</button>
        </div>

        <div class="deal-whatsapp__compose">
            <div class="deal-whatsapp__compose-field">
                <label class="sr-only" for="interacao-resumo">Resumo da interação</label>
                <textarea
                    id="interacao-resumo"
                    name="resumo"
                    rows="2"
                    minlength="3"
                    maxlength="2000"
                    required
                    placeholder="Resuma o contato realizado…"
                    aria-describedby="interacao-resumo-error"
                    data-interaction-field="resumo"
                    disabled
                ><?= e((string) $valores['resumo']) ?></textarea>
            </div>
            <button class="deal-whatsapp__submit" type="submit" data-interaction-submit disabled>Registrar interação</button>
        </div>

        <p class="deal-whatsapp__error" id="interacao-resumo-error" role="alert" data-interaction-error="resumo"<?= $erro('resumo') === '' ? ' hidden' : '' ?>><?= e($erro('resumo')) ?></p>
        <p class="deal-whatsapp__feedback" role="alert" data-interaction-feedback hidden></p>
        <p class="deal-whatsapp__success" role="status" aria-live="polite" data-interaction-success hidden></p>
    </form>
</section>
