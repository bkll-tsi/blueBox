<?php

declare(strict_types=1);

/**
 * Select padrão com label, opção vazia opcional e erro acessível.
 *
 * @var string $id
 * @var string $name
 * @var string $label
 * @var string|int|null $value
 * @var array<int, array{value:string|int,label:string}> $options
 * @var string|null $blank
 * @var string|null $hint
 * @var string|null $error
 * @var bool|null $disabled
 */
$id = is_string($id ?? null) ? $id : 'select';
$name = is_string($name ?? null) ? $name : $id;
$label = is_string($label ?? null) ? $label : 'Selecione';
$value = $value ?? '';
$options = is_array($options ?? null) ? $options : [];
$blank = is_string($blank ?? null) ? $blank : null;
$hint = is_string($hint ?? null) ? $hint : null;
$error = is_string($error ?? null) && $error !== '' ? $error : null;
$disabled = (bool) ($disabled ?? false);
$errorId = $id . '-error';
$hintId = $id . '-hint';
$describedBy = implode(' ', array_filter([
    $error !== null ? $errorId : null,
    $hint !== null ? $hintId : null,
], static fn (?string $item): bool => $item !== null));
?>
<div class="field<?= $error !== null ? ' field--error' : '' ?>">
    <label for="<?= e($id) ?>"><?= e($label) ?></label>
    <select
        id="<?= e($id) ?>"
        name="<?= e($name) ?>"
        <?= $disabled ? 'disabled' : '' ?>
        <?= $error !== null ? 'aria-invalid="true"' : '' ?>
        <?= $describedBy !== '' ? 'aria-describedby="' . e($describedBy) . '"' : '' ?>
    >
        <?php if ($blank !== null): ?>
            <option value=""><?= e($blank) ?></option>
        <?php endif; ?>
        <?php foreach ($options as $option): ?>
            <?php
            $optionValue = (string) ($option['value'] ?? '');
            $optionLabel = (string) ($option['label'] ?? '');
            ?>
            <option value="<?= e($optionValue) ?>"<?= $optionValue === (string) $value ? ' selected' : '' ?>>
                <?= e($optionLabel) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if ($hint !== null): ?>
        <p class="field__hint" id="<?= e($hintId) ?>"><?= e($hint) ?></p>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <p class="field__error" id="<?= e($errorId) ?>"><?= e($error) ?></p>
    <?php endif; ?>
</div>
