<?php

declare(strict_types=1);

/** @var string $stage */
/** @var string $emailMasked */
/** @var array<string, string> $errors */
$stage = ($stage ?? 'codigo') === 'senha' ? 'senha' : 'codigo';
$emailMasked = (string) ($emailMasked ?? '');
$errors = is_array($errors ?? null) ? $errors : [];
$firstError = first_error_field(array_diff_key($errors, ['geral' => true]));
$generalError = (string) ($errors['geral'] ?? '');
$hasCodeError = has_error($errors, 'codigo');
$hasNewPasswordError = has_error($errors, 'nova_senha');
$hasConfirmError = has_error($errors, 'nova_senha_confirmacao');
$authVariant = 'password';
?>
<?php if ($stage === 'codigo'): ?>
    <div class="recovery-card recovery-card--code">
        <div class="recovery-content recovery-content--compact">
            <a class="recovery-back recovery-back--small" href="<?= e(url('/recuperar-senha')) ?>">
                <span class="recovery-icon recovery-icon--arrow" aria-hidden="true"></span>
                <span>Voltar</span>
            </a>

            <div class="recovery-body">
                <div class="recovery-heading">
                    <h1 class="recovery-title" id="auth-title">Digite o código</h1>
                    <p class="recovery-subtitle recovery-email-line">
                        <span class="recovery-email-line__text">Enviamos um código de 6 dígitos para</span>
                        <span class="recovery-email-line__target">
                            <strong><?= e($emailMasked !== '' ? $emailMasked : 'seu e-mail') ?></strong>
                        </span>
                    </p>
                </div>

                <?php if ($generalError !== ''): ?>
                    <p class="recovery-error recovery-error--general" role="alert"><?= e($generalError) ?></p>
                <?php endif; ?>

                <div class="recovery-code-block">
                    <form id="recovery-code-form" class="recovery-code-form" method="post" action="<?= e(url('/redefinir-senha/validar')) ?>" novalidate>
                        <?= csrf_field() ?>

                        <fieldset class="recovery-code-fieldset">
                            <legend class="sr-only">Código de recuperação</legend>
                            <div class="recovery-code" data-code-group>
                                <?php for ($i = 0; $i < 6; $i++): ?>
                                    <input
                                        class="code-input"
                                        type="text"
                                        name="codigo[]"
                                        inputmode="numeric"
                                        pattern="[0-9]*"
                                        maxlength="1"
                                        value=""
                                        aria-label="Dígito <?= $i + 1 ?> de 6"
                                        autocomplete="<?= $i === 0 ? 'one-time-code' : 'off' ?>"
                                        <?= $i === 0 ? 'id="codigo" autofocus' : '' ?>
                                        <?= $hasCodeError ? 'aria-invalid="true" aria-describedby="codigo-error"' : '' ?>
                                    >
                                <?php endfor; ?>
                            </div>
                            <?php if ($hasCodeError): ?>
                                <p class="recovery-error" id="codigo-error" role="alert"><?= e(error_for($errors, 'codigo')) ?></p>
                            <?php endif; ?>
                        </fieldset>
                    </form>

                    <form class="recovery-resend" method="post" action="<?= e(url('/redefinir-senha/reenviar')) ?>">
                        <?= csrf_field() ?>
                        <button class="recovery-resend__timer" type="submit" data-resend-button data-resend-countdown="60">
                            Reenviar código em 01:00
                        </button>
                        <span class="recovery-resend__help">
                            <span class="recovery-icon recovery-icon--info" aria-hidden="true"></span>
                            <span>Não recebeu o código?</span>
                        </span>
                    </form>
                </div>

                <button
                    class="recovery-button recovery-button--compact"
                    type="submit"
                    form="recovery-code-form"
                    data-submit-once
                    data-label="Validando código"
                >
                    Validar código
                </button>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="recovery-card recovery-card--password">
        <div class="recovery-content recovery-content--compact">
            <a class="recovery-back recovery-back--small" href="<?= e(url('/login')) ?>">
                <span class="recovery-icon recovery-icon--arrow" aria-hidden="true"></span>
                <span>Voltar</span>
            </a>

            <form class="recovery-body" method="post" action="<?= e(url('/redefinir-senha')) ?>" novalidate>
                <?= csrf_field() ?>

                <div class="recovery-heading">
                    <h1 class="recovery-title" id="auth-title">Crie uma nova senha</h1>
                    <p class="recovery-subtitle">Escolha uma senha forte, diferente das anteriores.</p>
                </div>

                <?php if ($generalError !== ''): ?>
                    <p class="recovery-error recovery-error--general" role="alert"><?= e($generalError) ?></p>
                <?php endif; ?>

                <div class="recovery-fields">
                    <div class="recovery-field-block">
                        <div class="recovery-password-group<?= $hasNewPasswordError ? ' recovery-field--error' : '' ?>">
                            <div class="recovery-label-row">
                                <label class="recovery-label" for="nova_senha">Nova senha</label>
                                <span class="recovery-hint">Mínimo 12 caracteres</span>
                            </div>
                            <div class="recovery-control recovery-control--round">
                                <span class="recovery-icon recovery-icon--lock" aria-hidden="true"></span>
                                <input
                                    id="nova_senha"
                                    name="nova_senha"
                                    type="password"
                                    value=""
                                    placeholder="Digite a nova senha"
                                    maxlength="128"
                                    autocomplete="new-password"
                                    data-password-input
                                    <?= $firstError === 'nova_senha' ? 'autofocus' : '' ?>
                                    <?= $hasNewPasswordError ? 'aria-invalid="true"' : '' ?>
                                    aria-describedby="nova_senha-error senha-help"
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
                            <p class="recovery-error" id="nova_senha-error" role="alert" data-password-error<?= $hasNewPasswordError ? '' : ' hidden' ?>><?= e($hasNewPasswordError ? error_for($errors, 'nova_senha') : 'Informe a nova senha.') ?></p>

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

                    <div class="recovery-field-block">
                        <div class="recovery-field<?= $hasConfirmError ? ' recovery-field--error' : '' ?>">
                            <label class="recovery-label" for="nova_senha_confirmacao">Confirmar senha</label>
                            <div class="recovery-control recovery-control--round">
                                <span class="recovery-icon recovery-icon--lock" aria-hidden="true"></span>
                                <input
                                    id="nova_senha_confirmacao"
                                    name="nova_senha_confirmacao"
                                    type="password"
                                    value=""
                                    placeholder="Confirme a nova senha"
                                    maxlength="128"
                                    autocomplete="new-password"
                                    data-password-confirm
                                    <?= $firstError === 'nova_senha_confirmacao' ? 'autofocus' : '' ?>
                                    <?= $hasConfirmError ? 'aria-invalid="true" aria-describedby="nova_senha_confirmacao-error"' : 'aria-describedby="senha-match"' ?>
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
                            <?php if ($hasConfirmError): ?>
                                <p class="recovery-error" id="nova_senha_confirmacao-error" role="alert" data-confirm-server-error><?= e(error_for($errors, 'nova_senha_confirmacao')) ?></p>
                            <?php endif; ?>
                        </div>

                        <p class="recovery-match recovery-match--neutral" id="senha-match" data-password-match role="status" aria-live="polite"<?= $hasConfirmError ? ' hidden' : '' ?>>
                            <span class="recovery-match__mark" aria-hidden="true"></span>
                            <span data-password-match-label>As senhas precisam ser iguais</span>
                        </p>
                    </div>
                </div>

                <button class="recovery-button recovery-button--compact" type="submit" data-submit-once data-label="Redefinindo senha">
                    Redefinir senha
                </button>
            </form>
        </div>
    </div>
<?php endif; ?>
