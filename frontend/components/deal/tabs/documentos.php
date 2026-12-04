<?php

declare(strict_types=1);

use App\Models\Documento;
use App\Models\Usuario;

/**
 * Aba Documentos do negócio (TASK-14).
 *
 * Estrutura alinhada ao frame "03i · Detalhe do negócio · anexar documento":
 * cabeçalho com ação "+ Anexar", lista compacta e modal de anexo com dropzone.
 * O download é um link autenticado e a exclusão é um POST com CSRF; sem
 * JavaScript, o download continua funcionando.
 *
 * @var int $negocioId
 * @var Usuario $usuario
 * @var bool $admin
 * @var array<int, Documento> $documentos
 * @var string $docsUrl
 */

$downloadUrl = static fn (Documento $documento): string => $docsUrl . '/' . $documento->id;
$excluirUrl = static fn (Documento $documento): string => $docsUrl . '/' . $documento->id . '/excluir';
$podeExcluir = static fn (Documento $documento): bool => $admin || $documento->enviadoPor === $usuario->id;
$iconeAnexo = asset('icons/upload.svg');
$iconeFechar = asset('icons/x.png');
?>
<link rel="stylesheet" href="<?= e(asset('css/deal-documents.css')) ?>">

<section
    class="deal-documents"
    id="documentos"
    data-documents
    data-docs-url="<?= e($docsUrl) ?>"
    data-upload-url="<?= e($docsUrl) ?>"
    data-csrf="<?= e(csrf_token()) ?>"
    aria-labelledby="deal-documents-title"
>
    <div class="deal-documents__head">
        <div class="deal-documents__heading">
            <h2 class="deal-documents__title" id="deal-documents-title">Documentos</h2>
        </div>

        <button class="deal-documents__attach" type="button" data-doc-open>+ Anexar</button>
    </div>

    <p class="deal-documents__toast" role="status" aria-live="polite" data-doc-toast hidden></p>

    <div class="deal-documents__table-wrap" role="region" aria-label="Documentos anexados" tabindex="0">
        <table class="deal-documents__table">
            <caption class="sr-only">Documentos anexados ao negócio</caption>
            <thead>
                <tr>
                    <th scope="col">Documento</th>
                    <th scope="col">Tamanho</th>
                    <th scope="col">Tipo de documento</th>
                    <th scope="col">Enviado por</th>
                    <th scope="col">Data</th>
                    <th scope="col"><span class="sr-only">Ações</span></th>
                </tr>
            </thead>
            <tbody data-doc-list>
                <?php if ($documentos === []): ?>
                    <tr>
                        <td class="deal-documents__empty" colspan="6">Nenhum documento anexado.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($documentos as $documento): ?>
                    <?php
                    $baixar = $downloadUrl($documento);
                    $titulo = $documento->titulo();
                    $isLink = $documento->isLink();
                    ?>
                    <tr data-doc-item data-doc-id="<?= e((string) $documento->id) ?>">
                        <td>
                            <div class="deal-documents__file">
                                <span
                                    class="deal-documents__icon deal-documents__icon--<?= e($documento->icone()) ?>"
                                    aria-hidden="true"
                                ><?= e($documento->extensaoLabel()) ?></span>
                                <?php if ($isLink): ?>
                                    <a
                                        class="deal-documents__name deal-documents__name--link"
                                        href="<?= e((string) $documento->link) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        title="<?= e($titulo) ?>"
                                        aria-label="Abrir <?= e($titulo) ?>"
                                    ><?= e($titulo) ?></a>
                                <?php else: ?>
                                    <a
                                        class="deal-documents__name"
                                        href="<?= e($baixar) ?>"
                                        title="<?= e($titulo) ?>"
                                        aria-label="Baixar <?= e($titulo) ?>"
                                    ><?= e($titulo) ?></a>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="deal-documents__meta"><?= e($documento->tamanhoFormatado()) ?></td>
                        <td class="deal-documents__meta"><?= e($documento->tipoDocumentoLabel()) ?></td>
                        <td class="deal-documents__meta"><?= e($documento->enviadoPorCompleto()) ?></td>
                        <td class="deal-documents__meta">
                            <time datetime="<?= e($documento->criadoEm?->format('c') ?? '') ?>">
                                <?= e(datetime_br($documento->criadoEm?->format('Y-m-d H:i:s'))) ?>
                            </time>
                        </td>
                        <td>
                            <div class="deal-documents__actions">
                                <?php if ($isLink): ?>
                                    <a
                                        class="deal-documents__action"
                                        href="<?= e((string) $documento->link) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        aria-label="Abrir <?= e($titulo) ?>"
                                    >Abrir</a>
                                <?php else: ?>
                                    <a
                                        class="deal-documents__action"
                                        href="<?= e($baixar) ?>"
                                        aria-label="Baixar <?= e($titulo) ?>"
                                    >Baixar</a>
                                <?php endif; ?>

                                <?php if ($podeExcluir($documento)): ?>
                                    <form
                                        class="deal-documents__delete-form"
                                        method="post"
                                        action="<?= e($excluirUrl($documento)) ?>"
                                        data-doc-delete-form
                                        data-doc-name="<?= e($titulo) ?>"
                                    >
                                        <?= csrf_field() ?>
                                        <button
                                            class="deal-documents__action deal-documents__action--danger"
                                            type="submit"
                                            data-doc-delete
                                        >Excluir</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <dialog class="deal-documents__dialog deal-documents__dialog--upload" data-doc-upload-dialog aria-labelledby="doc-upload-title">
        <form
            class="deal-documents__dialog-form"
            method="post"
            action="<?= e($docsUrl) ?>"
            enctype="multipart/form-data"
            data-doc-upload-form
        >
            <?= csrf_field() ?>
            <header class="deal-documents__dialog-head deal-documents__dialog-head--upload">
                <span class="deal-documents__dialog-icon" aria-hidden="true">
                    <img src="<?= e($iconeAnexo) ?>" alt="" width="18" height="18">
                </span>
                <h2 class="deal-documents__dialog-title" id="doc-upload-title">Anexar documento</h2>
                <button class="deal-documents__dialog-close" type="button" data-doc-upload-close aria-label="Fechar">
                    <img class="icon-x" src="<?= e($iconeFechar) ?>" alt="" width="18" height="18">
                </button>
            </header>

            <div class="deal-documents__dialog-body">
                <label class="deal-documents__dropzone" data-doc-dropzone for="doc-file">
                    <span class="deal-documents__drop-icon" aria-hidden="true">
                        <img src="<?= e($iconeAnexo) ?>" alt="" width="18" height="18">
                    </span>
                    <span class="deal-documents__drop-text">Arraste o arquivo para cá</span>
                    <span class="deal-documents__drop-hint">PDF, PNG, JPG ou DOCX · até 5 MB</span>
                    <span class="deal-documents__drop-button">Selecionar arquivo</span>
                    <input
                        class="sr-only"
                        id="doc-file"
                        type="file"
                        name="arquivo"
                        accept=".pdf,.png,.jpg,.jpeg,.docx,application/pdf,image/png,image/jpeg,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                        data-doc-input
                    >
                </label>

                <p class="deal-documents__selected" data-doc-selected hidden>
                    <span class="deal-documents__selected-name" data-doc-selected-name></span>
                    <button class="deal-documents__selected-clear" type="button" data-doc-clear aria-label="Remover arquivo selecionado">
                        <img class="icon-x" src="<?= e($iconeFechar) ?>" alt="" width="14" height="14">
                    </button>
                </p>

                <div class="deal-documents__or" aria-hidden="true">
                    <span class="deal-documents__or-line"></span>
                    <span class="deal-documents__or-text">ou adicione um link</span>
                    <span class="deal-documents__or-line"></span>
                </div>

                <div class="deal-documents__field">
                    <label for="doc-link">Endereço do link</label>
                    <input
                        id="doc-link"
                        name="link"
                        type="url"
                        placeholder="https://"
                        inputmode="url"
                        autocomplete="url"
                        data-doc-link
                    >
                </div>

                <div class="deal-documents__field">
                    <label for="doc-display-name">Nome de exibição (opcional)</label>
                    <input
                        id="doc-display-name"
                        name="nome_exibicao"
                        type="text"
                        placeholder="Ex.: Planta aprovada"
                        maxlength="160"
                        data-doc-display-name
                    >
                </div>

                <div class="deal-documents__field">
                    <label for="doc-type">Tipo de documento</label>
                    <select id="doc-type" name="tipo_documento" data-doc-type>
                        <option value="proposta" selected>Proposta</option>
                        <option value="contrato">Contrato</option>
                        <option value="foto">Foto</option>
                        <option value="planta">Planta</option>
                        <option value="outro">Outro</option>
                    </select>
                </div>

                <div class="deal-documents__field" data-doc-custom-type-wrap hidden>
                    <label for="doc-custom-type">Nome do tipo de documento</label>
                    <input
                        id="doc-custom-type"
                        name="tipo_documento_nome"
                        type="text"
                        placeholder="Ex.: Alvará"
                        maxlength="80"
                        data-doc-custom-type
                    >
                </div>

                <div class="deal-documents__progress" data-doc-progress hidden>
                    <span class="deal-documents__progress-label" data-doc-progress-label>Enviando…</span>
                    <span
                        class="deal-documents__track"
                        role="progressbar"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-valuenow="0"
                        aria-label="Progresso do upload"
                        data-doc-progressbar
                    >
                        <span class="deal-documents__fill" data-doc-progress-fill style="width: 0%"></span>
                    </span>
                </div>

                <p class="deal-documents__feedback" role="alert" data-doc-feedback hidden></p>
            </div>

            <footer class="deal-documents__dialog-actions">
                <button class="deal-documents__action" type="button" data-doc-upload-close>Cancelar</button>
                <button class="deal-documents__action deal-documents__action--primary" type="submit" data-doc-submit>Anexar ao negócio</button>
            </footer>
        </form>
    </dialog>

    <dialog class="deal-documents__dialog deal-documents__dialog--delete" data-doc-delete-dialog aria-labelledby="doc-delete-title">
        <form class="deal-documents__dialog-form" method="post" action="<?= e($docsUrl) ?>" data-doc-delete-confirm>
            <?= csrf_field() ?>
            <header class="deal-documents__dialog-head">
                <h2 class="deal-documents__dialog-title" id="doc-delete-title">Excluir documento</h2>
                <button class="deal-documents__dialog-close" type="button" data-doc-delete-close aria-label="Fechar">
                    <img class="icon-x" src="<?= e($iconeFechar) ?>" alt="" width="18" height="18">
                </button>
            </header>

            <div class="deal-documents__dialog-body">
                <p>Excluir <strong data-doc-delete-name>este documento</strong>?</p>
                <p class="deal-documents__dialog-note">
                    O arquivo será removido do negócio e não poderá ser baixado novamente.
                </p>
                <p class="deal-documents__feedback" role="alert" data-doc-delete-feedback hidden></p>
            </div>

            <footer class="deal-documents__dialog-actions">
                <button class="deal-documents__action" type="button" data-doc-delete-close>Voltar</button>
                <button class="deal-documents__action deal-documents__action--danger" type="submit">Excluir documento</button>
            </footer>
        </form>
    </dialog>
</section>
