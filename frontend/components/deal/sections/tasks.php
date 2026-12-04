<?php

declare(strict_types=1);

use App\Models\Tarefa;
use App\Models\Usuario;

/**
 * Seção "Tarefas" do Resumo do negócio (TASK-13).
 *
 * A composição segue o bloco do frame "03 · Detalhe do negócio (modal)" e o
 * estado de edição do frame "03l · Detalhe do negócio · editar tarefa":
 * lista compacta, progresso, edição inline e confirmação de cancelamento.
 * Sem JavaScript, os links abrem o fragmento com o editor já aberto e os
 * formulários seguem por POST tradicional.
 *
 * @var int $negocioId
 * @var Usuario $usuario
 * @var bool $admin
 * @var bool $podeCriar
 * @var array{tarefas:array<int, Tarefa>,pendentes:int,atrasadas:int} $lista
 * @var array<int, Usuario> $responsaveis
 * @var string $tasksUrl
 * @var bool $nova
 * @var Tarefa|null $editando
 * @var Tarefa|null $confirmando
 */

$tarefas = $lista['tarefas'];
$pendentes = (int) $lista['pendentes'];
$atrasadas = (int) $lista['atrasadas'];

$contagem = $pendentes . ($pendentes === 1 ? ' pendente' : ' pendentes');
if ($atrasadas > 0) {
    $contagem .= ' · ' . $atrasadas . ($atrasadas === 1 ? ' atrasada' : ' atrasadas');
}

$totalAtivas = 0;
$totalConcluidas = 0;

foreach ($tarefas as $tarefa) {
    if ($tarefa->estaCancelada()) {
        continue;
    }

    $totalAtivas++;

    if ($tarefa->estaConcluida()) {
        $totalConcluidas++;
    }
}

$percentual = $totalAtivas > 0 ? (int) round(($totalConcluidas / $totalAtivas) * 100) : 0;

$podeGerenciar = static fn (Tarefa $tarefa): bool => $admin || $tarefa->criadoPor === $usuario->id;
$podeConcluir = static fn (Tarefa $tarefa): bool => $admin
    || $tarefa->criadoPor === $usuario->id
    || $tarefa->responsavelId === $usuario->id;

$acaoUrl = static fn (int $id): string => $tasksUrl . '/' . $id;
$excluirUrl = static fn (int $id): string => $tasksUrl . '/' . $id . '/excluir';
$editarHref = static fn (int $id): string => $tasksUrl . '?editar=' . $id;
$excluirHref = static fn (int $id): string => $tasksUrl . '?excluir=' . $id;

$editorAberto = $nova || $editando !== null;
$editorId = $editando?->id ?? 0;
$editorAction = $editando !== null ? $acaoUrl($editando->id) : $tasksUrl;
$editorDeleteUrl = $editando !== null ? $excluirUrl($editando->id) : '';
$editorDeleteHref = $editando !== null ? $excluirHref($editando->id) : $tasksUrl;
$editorTitulo = $editando?->titulo ?? '';
$editorPrazo = $editando?->prazo?->format('Y-m-d\TH:i') ?? '';
$respSelecionado = $editando?->responsavelId ?? $usuario->id;
$editorConcluida = $editando?->estaConcluida() ?? false;
$voltarUrl = url('/funil/negocios/' . $negocioId . '?aba=resumo#resumo');
$hoje = new DateTimeImmutable();
?>
<link rel="stylesheet" href="<?= e(asset('css/deal-tasks.css')) ?>">

<div
    class="deal-tasks"
    data-deal-tasks
    data-tasks-base="<?= e($tasksUrl) ?>"
    data-tasks-url="<?= e($tasksUrl) ?>"
    data-negocio-id="<?= e((string) $negocioId) ?>"
    data-default-responsavel="<?= e((string) $usuario->id) ?>"
    data-hiding-done="0"
>
    <div class="deal-tasks__head">
        <div class="deal-tasks__heading">
            <h2 class="deal-tasks__title" id="deal-tasks-title">Tarefas</h2>
            <p class="deal-tasks__count" data-task-count aria-live="polite"><?= e($contagem) ?></p>
        </div>

        <div class="deal-tasks__tools">
            <button
                class="deal-tasks__tool"
                type="button"
                data-task-hide-done
                aria-pressed="false"
            >Ocultar itens marcados</button>

            <button
                class="deal-tasks__tool"
                type="button"
                data-task-delete-active
                disabled
            >Excluir</button>
        </div>
    </div>

    <div class="deal-tasks__progress" aria-hidden="true">
        <span class="deal-tasks__percent"><?= e((string) $percentual) ?>%</span>
        <span class="deal-tasks__track">
            <span class="deal-tasks__fill" style="width: <?= e((string) $percentual) ?>%"></span>
        </span>
    </div>

    <?php if ($tarefas === [] && !$editorAberto): ?>
        <p class="deal-tasks__empty">
            Nenhuma tarefa. Crie a primeira para não perder o follow-up.
        </p>
    <?php endif; ?>

    <ul class="deal-tasks__list" data-task-list aria-live="polite">
        <li
            class="deal-task deal-task--editor"
            data-task-editor-item
            <?= $editorAberto ? '' : 'hidden' ?>
        >
            <span class="deal-task__editor-check" aria-hidden="true">
                <span class="deal-task__check-box<?= $editorConcluida ? ' is-checked' : '' ?>"></span>
            </span>

            <form
                class="deal-task__editor"
                method="post"
                action="<?= e($editorAction) ?>"
                data-task-editor
                data-task-id="<?= e((string) $editorId) ?>"
                data-task-delete-url="<?= e($editorDeleteUrl) ?>"
                data-task-title="<?= e($editorTitulo) ?>"
            >
                <?= csrf_field() ?>
                <input type="hidden" name="acao" value="editar">

                <label class="sr-only" for="task-editor-titulo">Título da tarefa</label>
                <textarea
                    class="deal-task__editor-title"
                    id="task-editor-titulo"
                    name="titulo"
                    rows="2"
                    maxlength="160"
                    required
                    placeholder="O que precisa ser feito?"
                    data-task-editor-title
                ><?= e($editorTitulo) ?></textarea>

                <div class="deal-task__editor-actions">
                    <button
                        class="deal-task__editor-action deal-task__editor-action--primary"
                        type="submit"
                        data-task-editor-save
                    >Salvar</button>
                    <a
                        class="deal-task__editor-action"
                        href="<?= e($voltarUrl) ?>"
                        data-task-editor-cancel
                    >Cancelar</a>
                </div>

                <div class="deal-task__editor-fields">
                    <label class="sr-only" for="task-editor-responsavel">Responsável</label>
                    <select
                        class="deal-task__editor-select"
                        id="task-editor-responsavel"
                        name="responsavel_id"
                        required
                    >
                        <?php foreach ($responsaveis as $responsavel): ?>
                            <option
                                value="<?= e((string) $responsavel->id) ?>"
                                <?= $responsavel->id === $respSelecionado ? 'selected' : '' ?>
                            ><?= e(trim($responsavel->nome . ' ' . $responsavel->sobrenome)) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label class="sr-only" for="task-editor-prazo">Prazo</label>
                    <input
                        class="deal-task__editor-date"
                        id="task-editor-prazo"
                        name="prazo"
                        type="datetime-local"
                        value="<?= e($editorPrazo) ?>"
                    >

                    <a
                        class="deal-task__editor-remove"
                        href="<?= e($editorDeleteHref) ?>"
                        data-task-editor-delete
                        aria-label="Excluir tarefa"
                        <?= $editando !== null ? '' : 'hidden' ?>
                    ><img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="16" height="16"></a>

                    <button
                        class="deal-task__editor-remove"
                        type="button"
                        data-task-editor-close
                        aria-label="Fechar editor"
                        <?= $editando !== null ? 'hidden' : '' ?>
                    ><img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="16" height="16"></button>
                </div>

                <div class="deal-task__editor-feedback" data-task-feedback hidden></div>
            </form>
        </li>

        <?php foreach ($tarefas as $tarefa): ?>
            <?php
            $prazoAtrasado = $tarefa->prazo !== null && $tarefa->prazo < $hoje;
            $concluida = $tarefa->estaConcluida();
            $cancelada = $tarefa->estaCancelada();
            $emEdicao = $editorAberto && $editorId === $tarefa->id;
            $classe = 'deal-task';

            if ($concluida) {
                $classe .= ' deal-task--done';
            }

            if ($cancelada) {
                $classe .= ' deal-task--cancelled';
            }

            if (!$cancelada && $prazoAtrasado) {
                $classe .= ' deal-task--late';
            }

            if ($emEdicao) {
                $classe .= ' is-hidden-for-edit';
            }

            $checkId = 'task-check-' . $tarefa->id;
            $acaoCheck = $concluida ? 'reabrir' : 'concluir';
            ?>
            <li class="<?= e($classe) ?>" data-task-item data-task-id="<?= e((string) $tarefa->id) ?>">
                <?php if (!$cancelada && ($concluida ? $podeGerenciar($tarefa) : $podeConcluir($tarefa))): ?>
                    <form
                        class="deal-task__form"
                        method="post"
                        action="<?= e($acaoUrl($tarefa->id)) ?>"
                        data-task-toggle-form
                        data-task-id="<?= e((string) $tarefa->id) ?>"
                        data-task-delete-url="<?= e($excluirUrl($tarefa->id)) ?>"
                        data-task-title="<?= e($tarefa->titulo) ?>"
                    >
                        <?= csrf_field() ?>
                        <input type="hidden" name="acao" value="<?= e($acaoCheck) ?>">
                        <label class="deal-task__check" for="<?= e($checkId) ?>">
                            <input
                                type="checkbox"
                                id="<?= e($checkId) ?>"
                                data-task-toggle
                                <?= $concluida ? 'checked' : '' ?>
                            >
                            <span class="deal-task__check-box" aria-hidden="true"></span>
                            <span class="sr-only">
                                <?= $concluida ? 'Reabrir tarefa' : 'Concluir tarefa' ?>:
                                <?= e($tarefa->titulo) ?>
                            </span>
                        </label>
                        <noscript>
                            <button class="deal-task__noscript" type="submit">
                                <?= $concluida ? 'Reabrir' : 'Concluir' ?>
                            </button>
                        </noscript>
                    </form>
                <?php else: ?>
                    <span class="deal-task__check deal-task__check--static" aria-hidden="true">
                        <span class="deal-task__check-box<?= $concluida ? ' is-checked' : '' ?>"></span>
                    </span>
                <?php endif; ?>

                <div class="deal-task__main">
                    <div class="deal-task__title-row">
                        <?php if (!$cancelada && $podeGerenciar($tarefa)): ?>
                            <a
                                class="deal-task__title"
                                href="<?= e($editarHref($tarefa->id)) ?>"
                                title="Editar tarefa"
                                aria-label="Editar tarefa: <?= e($tarefa->titulo) ?>"
                                data-task-edit
                                data-task-id="<?= e((string) $tarefa->id) ?>"
                                data-task-action="<?= e($acaoUrl($tarefa->id)) ?>"
                                data-task-titulo="<?= e($tarefa->titulo) ?>"
                                data-task-prazo="<?= e($tarefa->prazo?->format('Y-m-d\TH:i') ?? '') ?>"
                                data-task-responsavel="<?= e((string) $tarefa->responsavelId) ?>"
                                data-task-delete-url="<?= e($excluirUrl($tarefa->id)) ?>"
                            ><?= e($tarefa->titulo) ?></a>
                        <?php else: ?>
                            <span class="deal-task__title"><?= e($tarefa->titulo) ?></span>
                        <?php endif; ?>

                        <?php if ($cancelada): ?>
                            <span class="deal-task__pill deal-task__pill--cancelled">Cancelada</span>
                        <?php elseif ($prazoAtrasado): ?>
                            <span class="deal-task__pill deal-task__pill--late">Atrasada</span>
                        <?php endif; ?>
                    </div>

                    <div class="deal-task__meta">
                        <span class="deal-task__owner">
                            <span class="deal-task__avatar" aria-hidden="true"><?= e($tarefa->iniciaisResponsavel()) ?></span>
                            <?= e($tarefa->responsavelCompleto()) ?>
                        </span>

                        <span class="deal-task__due">
                            <?= $tarefa->prazo !== null
                                ? e(datetime_br($tarefa->prazo->format('Y-m-d H:i:s')))
                                : 'Sem prazo' ?>
                        </span>
                    </div>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($podeCriar): ?>
        <a
            class="deal-tasks__add"
            href="<?= e($tasksUrl . '?nova=1') ?>"
            data-task-new
        >Adicionar um item</a>
    <?php endif; ?>

    <dialog
        class="deal-task-confirm"
        data-task-delete-dialog
        data-open="<?= $confirmando !== null ? '1' : '0' ?>"
        aria-labelledby="deal-task-delete-title"
        <?= $confirmando !== null ? 'open' : '' ?>
    >
        <form
            class="deal-task-confirm__form"
            method="post"
            action="<?= $confirmando !== null ? e($excluirUrl($confirmando->id)) : e($tasksUrl) ?>"
            data-task-delete-form
        >
            <?= csrf_field() ?>
            <header class="deal-task-confirm__head">
                <h2 class="deal-task-confirm__title" id="deal-task-delete-title">Excluir tarefa</h2>
                <button class="deal-task-confirm__close" type="button" data-task-delete-close aria-label="Fechar"><img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="16" height="16"></button>
            </header>

            <div class="deal-task-confirm__body">
                <p>
                    Excluir
                    <strong data-task-delete-name><?= e($confirmando?->titulo ?? 'esta tarefa') ?></strong>?
                </p>
                <p class="deal-task-confirm__note">
                    As tarefas serão removidas definitivamente do negócio e do histórico de tarefas.
                </p>
                <div class="deal-task-confirm__feedback" data-task-delete-feedback hidden></div>
            </div>

            <footer class="deal-task-confirm__actions">
                <a class="deal-task-confirm__action" href="<?= e($voltarUrl) ?>" data-task-delete-close>Voltar</a>
                <button class="deal-task-confirm__action deal-task-confirm__action--danger" type="submit" data-task-delete-submit>Excluir tarefa</button>
            </footer>
        </form>
    </dialog>
</div>
