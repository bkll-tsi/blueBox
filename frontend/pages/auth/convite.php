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
$partesConvite = $nomeConvite !== '' ? preg_split('/\s+/u', trim($nomeConvite), 2) : [];
$nomePadrao = (string) ($partesConvite[0] ?? '');
$sobrenomePadrao = (string) ($partesConvite[1] ?? '');
$nome = (string) ($old['nome'] ?? ($old === [] ? $nomePadrao : ''));
$sobrenome = (string) ($old['sobrenome'] ?? ($old === [] ? $sobrenomePadrao : ''));
$whatsapp = (string) ($old['whatsapp'] ?? '');
$termosMarcados = !empty($old['termos']);
$hasPasswordError = has_error($errors, 'senha');
$hasConfirmError = has_error($errors, 'senha_confirmacao');
$authVariant = 'signup';
$step = 1;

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
    <div class="signup-state">
        <span class="signup-state__icon" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="16" cy="16" r="11" stroke="currentColor" stroke-width="2.2"/>
                <path d="M16 10V17" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                <circle cx="16" cy="21.5" r="1.2" fill="currentColor"/>
            </svg>
        </span>

        <div class="signup-heading signup-heading--center">
            <h1 class="signup-title" id="auth-title"><?= e($estadoTitulo) ?></h1>
            <?php if ($empresa !== ''): ?>
                <p class="signup-subtitle">Convite de <strong><?= e($empresa) ?></strong>.</p>
            <?php endif; ?>
        </div>

        <p class="signup-subtitle" <?= $geral !== '' ? 'role="alert"' : '' ?>><?= e($geral !== '' ? $geral : $estadoTexto) ?></p>

        <div class="signup-actions">
            <a class="signup-btn signup-btn--primary signup-btn--block" href="<?= e(url('/login')) ?>">Ir para o login</a>
        </div>
    </div>
<?php else: ?>
    <div class="signup-heading">
        <h1 class="signup-title" id="auth-title">
            Você foi convidado para
            <span class="signup-title__accent"><?= e($empresa) ?></span>
        </h1>
        <p class="signup-subtitle">Aceite o convite para criar seu acesso. Válido até <?= e(datetime_br($expiraEm)) ?>.</p>
    </div>

    <?php if ($geral !== ''): ?>
        <p class="signup-general-error" role="alert" tabindex="-1" <?= $firstError === null ? 'autofocus' : '' ?>>
            <?= e($geral) ?>
        </p>
    <?php endif; ?>

    <form class="signup-form" method="post" action="<?= e(url('/convite/' . rawurlencode($token))) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="signup-grid-2">
            <div class="signup-field<?= has_error($errors, 'nome') ? ' signup-field--error' : '' ?>">
                <label class="signup-label" for="nome">Nome</label>
                <div class="signup-control">
                    <span class="signup-icon signup-icon--user" aria-hidden="true"></span>
                    <input
                        id="nome"
                        name="nome"
                        type="text"
                        value="<?= e($nome) ?>"
                        placeholder="Chester"
                        maxlength="80"
                        autocomplete="given-name"
                        data-signup-validate="name"
                        <?= $firstError === 'nome' ? 'autofocus' : '' ?>
                        <?= has_error($errors, 'nome') ? 'aria-invalid="true"' : '' ?>
                        aria-describedby="nome-error"
                    >
                </div>
                <p class="signup-error" id="nome-error" role="alert" data-signup-error<?= has_error($errors, 'nome') ? '' : ' hidden' ?>><?= e(has_error($errors, 'nome') ? error_for($errors, 'nome') : 'Informe o nome.') ?></p>
            </div>

            <div class="signup-field<?= has_error($errors, 'sobrenome') ? ' signup-field--error' : '' ?>">
                <label class="signup-label" for="sobrenome">Sobrenome</label>
                <div class="signup-control">
                    <span class="signup-icon signup-icon--user" aria-hidden="true"></span>
                    <input
                        id="sobrenome"
                        name="sobrenome"
                        type="text"
                        value="<?= e($sobrenome) ?>"
                        placeholder="Charles"
                        maxlength="80"
                        autocomplete="family-name"
                        data-signup-validate="surname"
                        <?= $firstError === 'sobrenome' ? 'autofocus' : '' ?>
                        <?= has_error($errors, 'sobrenome') ? 'aria-invalid="true"' : '' ?>
                        aria-describedby="sobrenome-error"
                    >
                </div>
                <p class="signup-error" id="sobrenome-error" role="alert" data-signup-error<?= has_error($errors, 'sobrenome') ? '' : ' hidden' ?>><?= e(has_error($errors, 'sobrenome') ? error_for($errors, 'sobrenome') : 'Informe o sobrenome.') ?></p>
            </div>
        </div>

        <div class="signup-grid-2">
            <div class="signup-field">
                <label class="signup-label" for="email">E-mail corporativo</label>
                <div class="signup-control signup-control--disabled">
                    <span class="signup-icon signup-icon--mail" aria-hidden="true"></span>
                    <input id="email" type="email" value="<?= e($email) ?>" disabled autocomplete="email" aria-describedby="email-help">
                </div>
                <p class="signup-hint signup-hint--wrap" id="email-help">O convite está vinculado a este e-mail e não pode ser trocado.</p>
            </div>

            <div class="signup-field<?= has_error($errors, 'whatsapp') ? ' signup-field--error' : '' ?>">
                <label class="signup-label" for="whatsapp">Contato</label>
                <div class="signup-control">
                    <span class="signup-icon signup-icon--chat" aria-hidden="true"></span>
                    <input
                        id="whatsapp"
                        name="whatsapp"
                        type="tel"
                        value="<?= e($whatsapp) ?>"
                        maxlength="15"
                        autocomplete="tel-national"
                        inputmode="numeric"
                        placeholder="(11) 90000-0000"
                        data-mask="whatsapp"
                        data-signup-validate="phone"
                        <?= $firstError === 'whatsapp' ? 'autofocus' : '' ?>
                        <?= has_error($errors, 'whatsapp') ? 'aria-invalid="true"' : '' ?>
                        aria-describedby="whatsapp-error"
                    >
                </div>
                <p class="signup-error" id="whatsapp-error" role="alert" data-signup-error<?= has_error($errors, 'whatsapp') ? '' : ' hidden' ?>><?= e(has_error($errors, 'whatsapp') ? error_for($errors, 'whatsapp') : 'Informe um WhatsApp válido com DDD.') ?></p>
            </div>
        </div>

        <div class="signup-field">
            <div class="recovery-field-block">
                <div class="recovery-password-group<?= $hasPasswordError ? ' recovery-field--error' : '' ?>">
                    <div class="recovery-label-row">
                        <label class="signup-label" for="senha">Senha</label>
                        <span class="signup-hint">Mínimo 12 caracteres</span>
                    </div>
                    <div class="recovery-control recovery-control--round">
                        <span class="recovery-icon recovery-icon--lock" aria-hidden="true"></span>
                        <input
                            id="senha"
                            name="senha"
                            type="password"
                            value=""
                            placeholder="Crie uma senha"
                            maxlength="128"
                            autocomplete="new-password"
                            data-password-input
                            data-password-empty="Informe a senha."
                            <?= $firstError === 'senha' ? 'autofocus' : '' ?>
                            <?= $hasPasswordError ? 'aria-invalid="true"' : '' ?>
                            aria-describedby="senha-error senha-help"
                        >
                        <button
                            class="recovery-password-toggle"
                            type="button"
                            data-password-toggle
                            aria-label="Mostrar senha"
                            aria-pressed="false"
                        >
                            <span class="recovery-password-eye" aria-hidden="true"></span>
                        </button>
                    </div>
                    <p class="signup-error" id="senha-error" role="alert" data-password-error<?= $hasPasswordError ? '' : ' hidden' ?>><?= e($hasPasswordError ? error_for($errors, 'senha') : 'Informe a senha.') ?></p>

                    <div class="recovery-strength" data-password-strength>
                        <div class="recovery-strength__bars" aria-hidden="true">
                            <span class="recovery-strength__bar" data-strength-bar></span>
                            <span class="recovery-strength__bar" data-strength-bar></span>
                            <span class="recovery-strength__bar" data-strength-bar></span>
                            <span class="recovery-strength__bar" data-strength-bar></span>
                        </div>
                        <div class="recovery-strength__meta" aria-live="polite">
                            <span class="recovery-strength__label" data-strength-label>Força da senha</span>
                            <span class="recovery-strength__hint" data-strength-hint>Use 12+ caracteres com letras, números e símbolos.</span>
                        </div>
                    </div>
                </div>

                <ul class="recovery-rules" id="senha-help" data-password-checklist>
                    <li class="recovery-rule" data-rule="length">
                        <span class="recovery-rule__mark" data-rule-icon aria-hidden="true"></span>
                        <span>12 a 128 caracteres</span>
                    </li>
                    <li class="recovery-rule" data-rule="upper">
                        <span class="recovery-rule__mark" data-rule-icon aria-hidden="true"></span>
                        <span>Uma letra maiúscula</span>
                    </li>
                    <li class="recovery-rule" data-rule="lower">
                        <span class="recovery-rule__mark" data-rule-icon aria-hidden="true"></span>
                        <span>Uma letra minúscula</span>
                    </li>
                    <li class="recovery-rule" data-rule="number">
                        <span class="recovery-rule__mark" data-rule-icon aria-hidden="true"></span>
                        <span>Um número</span>
                    </li>
                    <li class="recovery-rule" data-rule="special">
                        <span class="recovery-rule__mark" data-rule-icon aria-hidden="true"></span>
                        <span>Um caractere especial</span>
                    </li>
                    <li class="recovery-rule" data-rule="forbidden">
                        <span class="recovery-rule__mark" data-rule-icon aria-hidden="true"></span>
                        <span>Sem os caracteres &quot; &#39; \ &lt; &gt;</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="signup-field">
            <div class="recovery-field-block">
                <div class="recovery-field<?= $hasConfirmError ? ' recovery-field--error' : '' ?>">
                    <label class="signup-label" for="senha_confirmacao">Confirme a sua senha</label>
                    <div class="recovery-control recovery-control--round">
                        <span class="recovery-icon recovery-icon--lock" aria-hidden="true"></span>
                        <input
                            id="senha_confirmacao"
                            name="senha_confirmacao"
                            type="password"
                            value=""
                            placeholder="Confirme a sua senha"
                            maxlength="128"
                            autocomplete="new-password"
                            data-password-confirm
                            data-password-confirm-empty="Confirme a sua senha."
                            <?= $firstError === 'senha_confirmacao' ? 'autofocus' : '' ?>
                            <?= $hasConfirmError ? 'aria-invalid="true"' : '' ?>
                            aria-describedby="<?= $hasConfirmError ? 'senha_confirmacao-error' : 'senha-match' ?>"
                        >
                        <button
                            class="recovery-password-toggle"
                            type="button"
                            data-password-toggle
                            aria-label="Mostrar confirmação de senha"
                            aria-pressed="false"
                        >
                            <span class="recovery-password-eye" aria-hidden="true"></span>
                        </button>
                    </div>
                    <?php if ($hasConfirmError): ?>
                        <p class="signup-error" id="senha_confirmacao-error" role="alert" data-confirm-server-error><?= e(error_for($errors, 'senha_confirmacao')) ?></p>
                    <?php endif; ?>
                </div>

                <p class="recovery-match recovery-match--neutral" id="senha-match" data-password-match role="status" aria-live="polite"<?= $hasConfirmError ? ' hidden' : '' ?>>
                    <span class="recovery-match__mark" aria-hidden="true"></span>
                    <span data-password-match-label>As senhas precisam ser iguais</span>
                </p>
            </div>
        </div>

        <div class="signup-field">
            <label class="signup-terms<?= has_error($errors, 'termos') ? ' signup-terms--error' : '' ?>">
                <input
                    type="checkbox"
                    id="termos"
                    name="termos"
                    value="1"
                    <?= $termosMarcados ? 'checked' : '' ?>
                    <?= $firstError === 'termos' ? 'autofocus' : '' ?>
                    <?= has_error($errors, 'termos') ? 'aria-invalid="true" aria-describedby="termos-error"' : '' ?>
                >
                <span class="signup-check" aria-hidden="true"></span>
                <span>Li e aceito os <a href="#" data-signup-terms-link>Termos de uso</a> e a <a href="#" data-signup-terms-link>Política de privacidade</a></span>
            </label>
            <?php if (has_error($errors, 'termos')): ?>
                <p class="signup-error" id="termos-error" role="alert"><?= e(error_for($errors, 'termos')) ?></p>
            <?php endif; ?>
        </div>

        <div class="signup-actions">
            <div class="signup-actions__row">
                <a class="signup-btn signup-btn--ghost" href="<?= e(url('/login')) ?>">Voltar</a>
                <button class="signup-btn signup-btn--primary" type="submit" data-submit-once data-label="Aceitando convite">
                    Aceitar convite
                </button>
            </div>
            <p class="signup-footer">
                <span>Já tem uma conta?</span>
                <a href="<?= e(url('/login')) ?>">Entrar</a>
            </p>
        </div>
    </form>
<?php endif; ?>
