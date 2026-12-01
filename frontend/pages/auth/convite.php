<?php

declare(strict_types=1);

/** @var string $estado */
/** @var string $empresa */
/** @var string $email */
/** @var string $nomeConvite */
/** @var string $expiraEm */
/** @var string $token */
/** @var array<string, string> $errors */
/** @var array<string, mixed> $old */
$estado = is_string($estado ?? null) ? $estado : 'indisponivel';
$empresa = is_string($empresa ?? null) ? $empresa : '';
$email = is_string($email ?? null) ? $email : '';
$nomeConvite = is_string($nomeConvite ?? null) ? $nomeConvite : '';
$expiraEm = is_string($expiraEm ?? null) ? $expiraEm : '';
$token = is_string($token ?? null) ? $token : '';
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$valido = $estado === 'valido';
$geral = (string) ($errors['geral'] ?? '');
$firstError = first_error_field(array_diff_key($errors, ['geral' => true]));
$nome = (string) ($old['nome'] ?? ($old === [] ? $nomeConvite : ''));
$whatsapp = (string) ($old['whatsapp'] ?? '');
$termosMarcados = !empty($old['termos']);

$estadoTitulo = match ($estado) {
    'expirado' => 'Este convite expirou',
    'cancelado' => 'Este convite foi cancelado',
    'limite_taxa' => 'Muitas tentativas',
    default => 'Este convite não está mais disponível',
};

$estadoTexto = match ($estado) {
    'expirado' => 'O prazo deste link terminou e ele não pode mais ser usado. Peça um novo convite ao administrador da empresa.',
    'cancelado' => 'O administrador cancelou este convite. Se você ainda precisa de acesso, peça um novo convite.',
    'aceito' => 'Este link já foi utilizado. Se você já criou sua senha, entre com o e-mail do convite.',
    'limite_taxa' => 'Por segurança, aguarde alguns minutos antes de abrir outro convite.',
    default => 'Não é possível aceitar este convite. Fale com o administrador da empresa.',
};
?>
<?php if (!$valido): ?>
    <div style="text-align: center;">
        <div aria-hidden="true" style="display: grid; place-items: center; width: 56px; height: 56px; margin: 0 auto 8px; border-radius: 16px; background: #F3F5FB; color: var(--bb-primary);">
            <svg width="28" height="28" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="16" cy="16" r="11" stroke="currentColor" stroke-width="2.2"/>
                <path d="M16 10V17" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                <circle cx="16" cy="21.5" r="1.2" fill="currentColor"/>
            </svg>
        </div>
        <h1 class="auth-title" id="auth-title"><?= e($estadoTitulo) ?></h1>
        <?php if ($empresa !== ''): ?>
            <p class="auth-subtitle">Convite de <strong><?= e($empresa) ?></strong>.</p>
        <?php endif; ?>
        <p class="auth-subtitle" <?= $geral !== '' ? 'role="alert"' : '' ?>><?= e($geral !== '' ? $geral : $estadoTexto) ?></p>
        <a class="btn btn--primary btn--block" href="<?= e(url('/login')) ?>">Ir para o login</a>
    </div>
<?php else: ?>
    <h1 class="auth-title" id="auth-title">Você foi convidado para <span style="color: var(--bb-primary);"><?= e($empresa) ?></span></h1>
    <p class="auth-subtitle">Convite válido até <?= e(datetime_br($expiraEm)) ?>.</p>

    <?php if ($geral !== ''): ?>
        <div class="alert alert--error" role="alert" tabindex="-1" <?= $firstError === null ? 'autofocus' : '' ?>>
            <?= e($geral) ?>
        </div>
    <?php endif; ?>

    <form class="auth-form" method="post" action="<?= e(url('/convite/' . rawurlencode($token))) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="email">E-mail</label>
            <input id="email" type="email" value="<?= e($email) ?>" readonly aria-readonly="true" autocomplete="email">
            <p class="field__help">O convite está vinculado a este e-mail e não pode ser trocado.</p>
        </div>

        <div class="field<?= has_error($errors, 'nome') ? ' field--error' : '' ?>">
            <label for="nome">Nome</label>
            <input
                id="nome"
                name="nome"
                type="text"
                value="<?= e($nome) ?>"
                maxlength="80"
                autocomplete="name"
                required
                <?= $firstError === 'nome' ? 'autofocus' : '' ?>
                <?= has_error($errors, 'nome') ? 'aria-invalid="true" aria-describedby="nome-error"' : '' ?>
            >
            <?php if (has_error($errors, 'nome')): ?>
                <p class="field__error" id="nome-error" role="alert"><?= e(error_for($errors, 'nome')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field<?= has_error($errors, 'whatsapp') ? ' field--error' : '' ?>">
            <label for="whatsapp">WhatsApp</label>
            <input
                id="whatsapp"
                name="whatsapp"
                type="tel"
                value="<?= e($whatsapp) ?>"
                maxlength="15"
                autocomplete="tel-national"
                inputmode="numeric"
                placeholder="(11) 99999-9999"
                data-mask="whatsapp"
                required
                <?= $firstError === 'whatsapp' ? 'autofocus' : '' ?>
                <?= has_error($errors, 'whatsapp') ? 'aria-invalid="true" aria-describedby="whatsapp-error whatsapp-help"' : 'aria-describedby="whatsapp-help"' ?>
            >
            <p class="field__help" id="whatsapp-help">Informe DDD + número, com 10 ou 11 dígitos.</p>
            <?php if (has_error($errors, 'whatsapp')): ?>
                <p class="field__error" id="whatsapp-error" role="alert"><?= e(error_for($errors, 'whatsapp')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field<?= has_error($errors, 'senha') ? ' field--error' : '' ?>">
            <label for="senha">Senha</label>
            <input
                id="senha"
                name="senha"
                type="password"
                value=""
                maxlength="128"
                autocomplete="new-password"
                data-password-input
                required
                <?= $firstError === 'senha' ? 'autofocus' : '' ?>
                <?= has_error($errors, 'senha') ? 'aria-invalid="true" aria-describedby="senha-error senha-help"' : 'aria-describedby="senha-help"' ?>
            >
            <?php if (has_error($errors, 'senha')): ?>
                <p class="field__error" id="senha-error" role="alert"><?= e(error_for($errors, 'senha')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field<?= has_error($errors, 'senha_confirmacao') ? ' field--error' : '' ?>">
            <label for="senha_confirmacao">Confirme a senha</label>
            <input
                id="senha_confirmacao"
                name="senha_confirmacao"
                type="password"
                value=""
                maxlength="128"
                autocomplete="new-password"
                required
                <?= $firstError === 'senha_confirmacao' ? 'autofocus' : '' ?>
                <?= has_error($errors, 'senha_confirmacao') ? 'aria-invalid="true" aria-describedby="senha_confirmacao-error"' : '' ?>
            >
            <?php if (has_error($errors, 'senha_confirmacao')): ?>
                <p class="field__error" id="senha_confirmacao-error" role="alert"><?= e(error_for($errors, 'senha_confirmacao')) ?></p>
            <?php endif; ?>
        </div>

        <div class="password-help" id="senha-help">
            <p class="password-help__title">A senha deve conter:</p>
            <ul class="password-checklist" data-password-checklist>
                <li data-rule="length"><span aria-hidden="true">○</span> 12 a 128 caracteres</li>
                <li data-rule="upper"><span aria-hidden="true">○</span> Uma letra maiúscula</li>
                <li data-rule="lower"><span aria-hidden="true">○</span> Uma letra minúscula</li>
                <li data-rule="number"><span aria-hidden="true">○</span> Um número</li>
                <li data-rule="special"><span aria-hidden="true">○</span> Um caractere especial</li>
                <li data-rule="forbidden"><span aria-hidden="true">○</span> Sem os caracteres &quot; &#39; \ &lt; &gt;</li>
            </ul>
        </div>

        <div class="field field--check<?= has_error($errors, 'termos') ? ' field--error' : '' ?>">
            <label class="check">
                <input
                    type="checkbox"
                    id="termos"
                    name="termos"
                    value="1"
                    <?= $termosMarcados ? 'checked' : '' ?>
                    <?= $firstError === 'termos' ? 'autofocus' : '' ?>
                    <?= has_error($errors, 'termos') ? 'aria-invalid="true" aria-describedby="termos-error"' : '' ?>
                >
                <span>Li e aceito os termos de uso e a política de privacidade.</span>
            </label>
            <?php if (has_error($errors, 'termos')): ?>
                <p class="field__error" id="termos-error" role="alert"><?= e(error_for($errors, 'termos')) ?></p>
            <?php endif; ?>
        </div>

        <button class="btn btn--primary btn--block" type="submit" data-submit-once data-label="Aceitando convite">
            Aceitar convite
        </button>
    </form>
<?php endif; ?>
