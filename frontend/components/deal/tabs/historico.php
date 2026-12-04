<?php

declare(strict_types=1);

use App\Models\ComentarioNegocio;
use App\Models\HistoricoNegocio;
use App\Models\Usuario;

/**
 * Aba Histórico do negócio (TASK-12).
 *
 * Comentários do autor ficam acima da timeline imutável do sistema. O botão
 * "Mostrar/Ocultar detalhes" recolhe apenas os eventos do sistema; comentários
 * continuam visíveis. O editor aceita formatação básica e menções.
 *
 * Em `fragmento`, imprime apenas os <li> da página para o carregamento
 * incremental. A descrição é sempre escapada e `dados_json` nunca é exibido.
 *
 * @var array<int, HistoricoNegocio> $historicoItens
 * @var int $historicoPagina
 * @var bool $historicoTemMais
 * @var string $historicoUrl
 * @var string $historicoTabUrl
 * @var string $historicoModo
 * @var array<int, ComentarioNegocio> $comentarios
 * @var string $comentariosUrl
 * @var array<int, Usuario> $mencoes
 * @var Usuario $usuario
 */

$comentarios = $comentarios ?? [];
$mencoes = $mencoes ?? [];
$comentariosUrl = $comentariosUrl ?? url('/funil/negocios/' . $negocioId . '/comentarios');
$documentosUrl = $documentosUrl ?? (isset($negocioId) ? url('/funil/negocios/' . $negocioId . '/documentos') : '');
$historicoTabUrl = $historicoTabUrl ?? url('/funil/negocios/' . $negocioId . '/historico/aba');
$historicoModo = $historicoModo ?? 'completo';
$historicoItens = $historicoItens ?? [];
$historicoTemMais = (bool) ($historicoTemMais ?? false);
$historicoPagina = (int) ($historicoPagina ?? 1);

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

$rotuloComentarioQuando = static function (?DateTimeImmutable $data) use ($rotuloQuando): string {
    if ($data === null) {
        return '—';
    }

    return $rotuloQuando($data) . ', ' . $data->format('H:i');
};

$prefixoHistorico = static function (HistoricoNegocio $item): string {
    $tipo = $item->tipoLabel();
    $inicio = mb_strtolower(mb_substr(trim($item->descricao), 0, mb_strlen($tipo, 'UTF-8'), 'UTF-8'), 'UTF-8');

    return $inicio === mb_strtolower($tipo, 'UTF-8') ? 'Sistema' : $tipo;
};

ob_start();

foreach ($historicoItens as $item):
    $dataHora = $item->criadoEm?->format('Y-m-d H:i:s');
    $quando = $rotuloQuando($item->criadoEm);
    ?>
    <li class="deal-activity" data-history-item>
        <span class="deal-activity__dot" aria-hidden="true"></span>
        <div class="deal-activity__body">
            <p class="deal-activity__line">
                <strong><?= e($prefixoHistorico($item)) ?></strong>
                <span aria-hidden="true">·</span>
                <span><?= e($item->descricao) ?></span>
            </p>
            <p class="deal-activity__meta">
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
$iconeLivro = asset('icons/bookOpen.png');
$iconeLista = asset('icons/menu.png');
$iconeLink = asset('icons/link.png');
$iconeAnexo = asset('icons/upload.png');
$iconeUsuario = asset('icons/user.png');
$iconeFechar = asset('icons/x.png');
?>
<link rel="stylesheet" href="<?= e(asset('css/deal-history.css')) ?>">

<section
    class="deal-history"
    id="historico"
    data-history-root
    data-history-url="<?= e($historicoUrl) ?>"
    data-history-tab-url="<?= e($historicoTabUrl) ?>"
    data-comments-url="<?= e($comentariosUrl) ?>"
    aria-labelledby="deal-history-title"
>
    <header class="deal-history__head">
        <div class="deal-history__heading">
            <span class="deal-history__icon" aria-hidden="true">
                <img src="<?= e($iconeLivro) ?>" alt="" width="24" height="24">
            </span>
            <h2 class="deal-history__title" id="deal-history-title">Comentários e atividade</h2>
        </div>

        <button
            class="deal-history__toggle"
            type="button"
            data-history-toggle
            aria-controls="deal-history-details"
            aria-expanded="true"
        >Ocultar detalhes</button>
    </header>

    <p class="deal-history__feedback" role="status" aria-live="polite" data-history-feedback hidden></p>

    <form
        class="deal-comment-form"
        method="post"
        action="<?= e($comentariosUrl) ?>"
        data-comment-form
        data-docs-url="<?= e($documentosUrl) ?>"
    >
        <?= csrf_field() ?>
        <input type="hidden" name="conteudo" value="" data-comment-value>

        <div class="deal-comment-editor">
            <div class="deal-comment-toolbar" role="toolbar" aria-label="Formatação do comentário">
                <div class="deal-comment-toolbar__group">
                    <button type="button" class="deal-comment-tool deal-comment-tool--text" data-comment-format="bold" aria-label="Negrito" title="Negrito">B</button>
                    <button type="button" class="deal-comment-tool deal-comment-tool--text" data-comment-format="italic" aria-label="Itálico" title="Itálico"><em>I</em></button>
                    <button type="button" class="deal-comment-tool deal-comment-tool--text" data-comment-format="underline" aria-label="Sublinhado" title="Sublinhado"><u>U</u></button>
                    <button type="button" class="deal-comment-tool deal-comment-tool--text" data-comment-format="strikeThrough" aria-label="Riscado" title="Riscado"><s>S</s></button>
                    <button type="button" class="deal-comment-tool" data-comment-format="insertUnorderedList" aria-label="Lista com marcadores" title="Lista com marcadores">
                        <img src="<?= e($iconeLista) ?>" alt="" width="14" height="14">
                    </button>
                    <button type="button" class="deal-comment-tool deal-comment-tool--text" data-comment-format="insertOrderedList" aria-label="Lista numerada" title="Lista numerada">1.</button>
                    <button type="button" class="deal-comment-tool" data-comment-format="createLink" aria-label="Inserir link" title="Inserir link">
                        <img src="<?= e($iconeLink) ?>" alt="" width="14" height="14">
                    </button>
                </div>

                <div class="deal-comment-toolbar__end">
                    <button type="button" class="deal-comment-tool" data-comment-attach aria-label="Anexar documento" title="Anexar documento">
                        <img src="<?= e($iconeAnexo) ?>" alt="" width="14" height="14">
                    </button>
                    <button
                        type="button"
                        class="deal-comment-tool"
                        data-comment-mention
                        aria-label="Mencionar membro da equipe"
                        aria-expanded="false"
                        aria-controls="deal-comment-mentions"
                        title="Mencionar membro da equipe"
                    >
                        <img src="<?= e($iconeUsuario) ?>" alt="" width="14" height="14">
                    </button>
                    <button
                        type="button"
                        class="deal-comment-tool deal-comment-tool--help"
                        data-comment-help
                        aria-label="Ajuda do editor"
                        aria-expanded="false"
                        aria-controls="deal-comment-help-message"
                    >?</button>
                </div>
            </div>

            <div
                class="deal-comment-editor__area"
                contenteditable="true"
                role="textbox"
                aria-multiline="true"
                aria-label="Escreva um comentário"
                data-comment-editor
                data-comment-placeholder="Escreva um comentário…"
                data-empty="1"
            ></div>

            <input type="file" hidden data-comment-file accept=".pdf,.png,.jpg,.jpeg,.docx,application/pdf,image/png,image/jpeg,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
        </div>

        <div class="deal-comment-form__footer">
            <p class="deal-comment-form__feedback" role="alert" data-comment-feedback hidden></p>
            <button class="deal-comment-form__submit" type="submit" data-comment-submit disabled>Salvar</button>
        </div>

        <p class="deal-comment-help" id="deal-comment-help-message" role="status" data-comment-help-message hidden>
            O botão de user faz menções à outros membros da equipe. O botão Salvar fica ativo quando há conteúdo no campo de descrição.
        </p>

        <div
            class="deal-comment-mentions"
            id="deal-comment-mentions"
            data-comment-mentions
            hidden
            aria-label="Sugestões de menção"
        >
            <p class="deal-comment-mentions__title">Mencionar membro da equipe</p>

            <?php if ($mencoes === []): ?>
                <p class="deal-comment-mentions__empty">Nenhum outro membro ativo na equipe.</p>
            <?php else: ?>
                <ul class="deal-comment-mentions__list">
                    <?php foreach ($mencoes as $membro): ?>
                        <?php
                        if (!$membro instanceof Usuario) {
                            continue;
                        }

                        $nomeMembro = trim($membro->nome . ' ' . $membro->sobrenome);
                        $nomeMembro = $nomeMembro !== '' ? $nomeMembro : $membro->email;
                        $mencaoUrl = url('/funil?responsavel=' . $membro->id);
                        $partesMembro = preg_split('/\s+/u', $nomeMembro) ?: [];
                        $iniciaisMembro = mb_strtoupper(
                            (isset($partesMembro[0]) ? mb_substr($partesMembro[0], 0, 1, 'UTF-8') : '')
                            . (isset($partesMembro[1]) ? mb_substr($partesMembro[1], 0, 1, 'UTF-8') : ''),
                            'UTF-8'
                        );
                        $iniciaisMembro = $iniciaisMembro !== '' ? $iniciaisMembro : '?';
                        ?>
                        <li>
                            <button
                                type="button"
                                class="deal-comment-mention"
                                data-comment-mention-option
                                data-mention-name="<?= e($nomeMembro) ?>"
                                data-mention-href="<?= e($mencaoUrl) ?>"
                                data-mention-user-id="<?= e((string) $membro->id) ?>"
                            >
                                <span class="deal-comment-mention__avatar" aria-hidden="true"><?= e($iniciaisMembro) ?></span>
                                <span class="deal-comment-mention__info">
                                    <span class="deal-comment-mention__name"><?= e($nomeMembro) ?></span>
                                    <span class="deal-comment-mention__role">
                                        <?= e($membro->papel->isAdmin() ? 'Administrador' : 'Colaborador') ?>
                                    </span>
                                </span>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </form>

    <div class="deal-comments" data-comments-list>
        <?php foreach ($comentarios as $comentario): ?>
            <?php
            if (!$comentario instanceof ComentarioNegocio) {
                continue;
            }

            $podeEditarComentario = $comentario->podeEditar($usuario);
            $comentarioEdicaoUrl = $comentariosUrl . '/' . $comentario->id;
            $comentarioExclusaoUrl = $comentarioEdicaoUrl . '/excluir';
            ?>
            <article
                class="deal-comment"
                data-comment-item
                data-comment-id="<?= e((string) $comentario->id) ?>"
            >
                <span class="deal-comment__avatar" aria-hidden="true"><?= e($comentario->autorIniciais()) ?></span>

                <div class="deal-comment__body">
                    <header class="deal-comment__head">
                        <p class="deal-comment__author"><?= e($comentario->autor()) ?></p>
                        <time
                            class="deal-comment__time"
                            datetime="<?= e($comentario->criadoEm?->format('c') ?? '') ?>"
                        ><?= e($rotuloComentarioQuando($comentario->criadoEm)) ?></time>
                        <?php if ($comentario->foiEditado()): ?>
                            <span class="deal-comment__edited">editado</span>
                        <?php endif; ?>
                    </header>

                    <div class="deal-comment__content" data-comment-content><?= $comentario->conteudo ?></div>

                    <?php if ($podeEditarComentario): ?>
                        <div class="deal-comment__actions" data-comment-actions>
                            <button type="button" class="deal-comment__action" data-comment-edit>Editar</button>
                            <span aria-hidden="true">·</span>
                            <button
                                type="button"
                                class="deal-comment__action"
                                data-comment-delete
                                data-comment-name="<?= e($comentario->autor()) ?>"
                                data-comment-delete-url="<?= e($comentarioExclusaoUrl) ?>"
                            >Excluir</button>
                        </div>

                        <form
                            class="deal-comment__edit-form"
                            method="post"
                            action="<?= e($comentarioEdicaoUrl) ?>"
                            data-comment-edit-form
                            hidden
                        >
                            <?= csrf_field() ?>
                            <div
                                class="deal-comment__edit-editor"
                                contenteditable="true"
                                role="textbox"
                                aria-multiline="true"
                                aria-label="Editar comentário"
                                data-comment-edit-editor
                                data-empty="0"
                            ><?= $comentario->conteudo ?></div>
                            <input type="hidden" name="conteudo" value="" data-comment-edit-value>
                            <div class="deal-comment__edit-actions">
                                <button type="button" class="deal-comment__action" data-comment-edit-cancel>Cancelar</button>
                                <button type="submit" class="deal-comment__action deal-comment__action--primary" data-comment-edit-submit>Salvar</button>
                            </div>
                            <p class="deal-comment__feedback" role="alert" data-comment-edit-feedback hidden></p>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="deal-history__details" id="deal-history-details" data-history-details>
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
    </div>

    <dialog class="deal-history__dialog" data-comment-delete-dialog aria-labelledby="comment-delete-title">
        <form class="deal-history__dialog-form" method="post" action="" data-comment-delete-form>
            <?= csrf_field() ?>
            <header class="deal-history__dialog-head">
                <h2 class="deal-history__dialog-title" id="comment-delete-title">Excluir comentário</h2>
                <button class="deal-history__dialog-close" type="button" data-comment-delete-cancel aria-label="Fechar">
                    <img class="icon-x" src="<?= e($iconeFechar) ?>" alt="" width="16" height="16">
                </button>
            </header>

            <div class="deal-history__dialog-body">
                <p>Excluir o comentário de <strong data-comment-delete-name>este usuário</strong>?</p>
                <p class="deal-history__dialog-note">Esta ação não pode ser desfeita.</p>
                <p class="deal-comment__feedback" role="alert" data-comment-delete-feedback hidden></p>
            </div>

            <footer class="deal-history__dialog-actions">
                <button class="deal-history__dialog-action" type="button" data-comment-delete-cancel>Voltar</button>
                <button class="deal-history__dialog-action deal-history__dialog-action--danger" type="submit">Excluir</button>
            </footer>
        </form>
    </dialog>
</section>
