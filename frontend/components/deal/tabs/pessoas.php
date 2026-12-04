<?php

declare(strict_types=1);

use App\Models\Pessoa;
use App\Models\Usuario;

/**
 * Aba Pessoas do negócio (TASK-17).
 *
 * Lista os contatos envolvidos na negociação em cards e permite cadastrar um
 * novo contato em modal. O contato principal é único por negócio e serve como
 * referência para o vendedor. E-mail e telefone são sempre escapados e viram
 * links `mailto:`/`tel:`.
 *
 * @var int $negocioId
 * @var Usuario $usuario
 * @var bool $admin
 * @var array<int, Pessoa> $pessoas
 * @var string $pessoasUrl
 * @var callable(Pessoa):bool $podeExcluir
 */

$pessoas = $pessoas ?? [];
$total = count($pessoas);
$rotuloTotal = $total === 1 ? '1 contato' : $total . ' contatos';

$emails = [];
foreach ($pessoas as $pessoa) {
    if (!$pessoa instanceof Pessoa) {
        continue;
    }

    $email = mb_strtolower(trim((string) $pessoa->email), 'UTF-8');

    if ($email !== '') {
        $emails[$email] = ($emails[$email] ?? 0) + 1;
    }
}

$emailDuplicado = static function (Pessoa $pessoa) use ($emails): bool {
    $email = mb_strtolower(trim((string) $pessoa->email), 'UTF-8');

    return $email !== '' && ($emails[$email] ?? 0) > 1;
};
?>
<link rel="stylesheet" href="<?= e(asset('css/deal-persons.css')) ?>">

<section
    class="deal-persons"
    id="pessoas"
    data-persons-root
    data-persons-url="<?= e($pessoasUrl) ?>"
    aria-labelledby="deal-persons-title"
>
    <header class="deal-persons__head">
        <div class="deal-persons__heading">
            <h2 class="deal-persons__title" id="deal-persons-title">
                Contatos<span class="sr-only"> (<?= e($rotuloTotal) ?>)</span>
            </h2>
            <p class="deal-persons__hint">
                Os contatos são cadastrados aqui ou criados automaticamente quando o cliente chama pelo WhatsApp.
            </p>
        </div>

        <button class="deal-persons__add" type="button" data-person-open>
            + Adicionar contato
        </button>
    </header>

    <p class="deal-persons__toast" role="status" aria-live="polite" data-person-toast hidden></p>

    <?php if ($pessoas === []): ?>
        <div class="deal-persons__empty">
            <p>Nenhum contato cadastrado. Adicione o decisor do negócio.</p>
        </div>
    <?php else: ?>
        <ul class="deal-persons__list" aria-label="Contatos do negócio">
            <?php foreach ($pessoas as $pessoa): ?>
                <?php
                if (!$pessoa instanceof Pessoa) {
                    continue;
                }

                $emailNormalizado = mb_strtolower(trim((string) $pessoa->email), 'UTF-8');
                $telefone = $pessoa->telefoneFormatado();
                $telefoneDigitos = $pessoa->telefoneDigitos();
                ?>
                <li
                    class="deal-persons__person<?= $pessoa->principal ? ' is-primary' : '' ?>"
                    data-person-item
                    data-person-id="<?= e((string) $pessoa->id) ?>"
                    data-person-name="<?= e($pessoa->nome) ?>"
                    data-person-email="<?= e($emailNormalizado) ?>"
                >
                    <span class="deal-persons__avatar" aria-hidden="true"><?= e($pessoa->iniciais()) ?></span>

                    <div class="deal-persons__body">
                        <div class="deal-persons__name-row">
                            <h3 class="deal-persons__name"><?= e($pessoa->nome) ?></h3>

                            <?php if ($pessoa->cargo !== null): ?>
                                <span class="deal-persons__tag"><?= e($pessoa->cargo) ?></span>
                            <?php endif; ?>

                            <?php if ($pessoa->principal): ?>
                                <span
                                    class="deal-persons__tag deal-persons__tag--primary"
                                    title="Contato de referência do negócio"
                                >Principal</span>
                            <?php endif; ?>
                        </div>

                        <p class="deal-persons__meta">
                            <?php if ($pessoa->email !== null): ?>
                                <a class="deal-persons__contact" href="mailto:<?= e($pessoa->email) ?>">
                                    <?= e($pessoa->email) ?>
                                </a>
                            <?php endif; ?>

                            <?php if ($pessoa->email !== null && $telefone !== null): ?>
                                <span class="deal-persons__separator" aria-hidden="true">·</span>
                            <?php endif; ?>

                            <?php if ($telefone !== null && $telefoneDigitos !== ''): ?>
                                <a class="deal-persons__contact" href="tel:<?= e($telefoneDigitos) ?>">
                                    <?= e($telefone) ?>
                                </a>
                            <?php endif; ?>

                            <?php if ($pessoa->email === null && $telefone === null): ?>
                                <span class="deal-persons__contact deal-persons__contact--muted">
                                    Sem e-mail ou telefone
                                </span>
                            <?php endif; ?>
                        </p>

                        <?php if ($emailDuplicado($pessoa)): ?>
                            <p class="deal-persons__warning">
                                Este e-mail também está em outro contato do negócio.
                            </p>
                        <?php endif; ?>
                    </div>

                    <?php if ($podeExcluir($pessoa)): ?>
                        <button
                            class="deal-persons__remove"
                            type="button"
                            data-person-delete
                            data-person-id="<?= e((string) $pessoa->id) ?>"
                            data-person-name="<?= e($pessoa->nome) ?>"
                            data-person-action="<?= e($pessoasUrl . '/' . $pessoa->id . '/excluir') ?>"
                            aria-label="Excluir contato <?= e($pessoa->nome) ?>"
                            title="Excluir contato"
                        ><img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="12" height="12"></button>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <dialog
        class="deal-persons__dialog"
        data-person-dialog
        aria-labelledby="person-dialog-title"
    >
        <form class="deal-persons__dialog-form" method="post" action="<?= e($pessoasUrl) ?>" data-person-form>
            <?= csrf_field() ?>

            <header class="deal-persons__dialog-head">
                <h2 class="deal-persons__dialog-title" id="person-dialog-title">Novo contato</h2>
                <button class="deal-persons__dialog-close" type="button" data-person-close aria-label="Fechar">
                    <img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="16" height="16">
                </button>
            </header>

            <div class="deal-persons__dialog-body">
                <div class="deal-persons__field">
                    <label for="person-nome">Nome <span aria-hidden="true">*</span></label>
                    <input
                        id="person-nome"
                        name="nome"
                        type="text"
                        required
                        minlength="2"
                        maxlength="120"
                        autocomplete="name"
                        placeholder="Ex.: Maria Oliveira"
                        aria-describedby="person-nome-error"
                        data-person-field="nome"
                    >
                    <p class="deal-persons__error" id="person-nome-error" role="alert" data-person-error="nome" hidden></p>
                </div>

                <div class="deal-persons__field">
                    <label for="person-email">E-mail</label>
                    <input
                        id="person-email"
                        name="email"
                        type="email"
                        maxlength="180"
                        autocomplete="email"
                        placeholder="maria@empresa.com.br"
                        aria-describedby="person-email-error person-email-warning"
                        data-person-field="email"
                    >
                    <p class="deal-persons__hint" id="person-email-warning" data-person-email-warning hidden>
                        Este e-mail já pertence a outro contato do negócio. Você pode continuar.
                    </p>
                    <p class="deal-persons__error" id="person-email-error" role="alert" data-person-error="email" hidden></p>
                </div>

                <div class="deal-persons__field">
                    <label for="person-telefone">Telefone</label>
                    <input
                        id="person-telefone"
                        name="telefone"
                        type="tel"
                        inputmode="tel"
                        maxlength="20"
                        autocomplete="tel"
                        placeholder="(11) 90000-0000"
                        aria-describedby="person-telefone-error"
                        data-person-field="telefone"
                    >
                    <p class="deal-persons__error" id="person-telefone-error" role="alert" data-person-error="telefone" hidden></p>
                </div>

                <div class="deal-persons__field">
                    <label for="person-cargo">Cargo</label>
                    <input
                        id="person-cargo"
                        name="cargo"
                        type="text"
                        maxlength="80"
                        autocomplete="organization-title"
                        placeholder="Ex.: Diretora financeira"
                        aria-describedby="person-cargo-error"
                        data-person-field="cargo"
                    >
                    <p class="deal-persons__error" id="person-cargo-error" role="alert" data-person-error="cargo" hidden></p>
                </div>

                <div class="deal-persons__check">
                    <input id="person-principal" name="principal" type="checkbox" value="1" data-person-field="principal">
                    <label for="person-principal">
                        Contato principal
                        <span class="deal-persons__check-hint">
                            Referência do negócio. Ao marcar, o contato principal atual será desmarcado.
                        </span>
                    </label>
                </div>

                <p class="deal-persons__error" role="alert" data-person-error="principal" hidden></p>
                <p class="deal-persons__feedback" role="alert" data-person-feedback hidden></p>
            </div>

            <footer class="deal-persons__dialog-actions">
                <button class="deal-persons__action" type="button" data-person-close>Cancelar</button>
                <button class="deal-persons__action deal-persons__action--primary" type="submit" data-person-submit>
                    Adicionar contato
                </button>
            </footer>
        </form>
    </dialog>

    <dialog
        class="deal-persons__dialog deal-persons__dialog--delete"
        data-person-delete-dialog
        aria-labelledby="person-delete-title"
    >
        <form class="deal-persons__dialog-form" method="post" action="<?= e($pessoasUrl) ?>" data-person-delete-form>
            <?= csrf_field() ?>

            <header class="deal-persons__dialog-head">
                <h2 class="deal-persons__dialog-title" id="person-delete-title">Excluir contato</h2>
                <button class="deal-persons__dialog-close" type="button" data-person-delete-close aria-label="Fechar">
                    <img class="icon-x" src="<?= e(asset('icons/x.png')) ?>" alt="" width="16" height="16">
                </button>
            </header>

            <div class="deal-persons__dialog-body">
                <p>Excluir <strong data-person-delete-name>este contato</strong>?</p>
                <p class="deal-persons__dialog-note">
                    O contato será removido do negócio. Se era o principal, o negócio ficará sem contato de referência.
                </p>
                <p class="deal-persons__feedback" role="alert" data-person-delete-feedback hidden></p>
            </div>

            <footer class="deal-persons__dialog-actions">
                <button class="deal-persons__action" type="button" data-person-delete-close>Voltar</button>
                <button class="deal-persons__action deal-persons__action--danger" type="submit">
                    Excluir contato
                </button>
            </footer>
        </form>
    </dialog>
</section>
