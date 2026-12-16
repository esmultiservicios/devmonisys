<?php

function monisys_access_field(
    string $id,
    string $label,
    string $icon,
    string $placeholder,
    array $options = []
): void {
    $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    $type = $options['type'] ?? 'text';
    $attributes = ['id' => $id, 'type' => $type, 'placeholder' => $placeholder] + $options;
    ?>
    <div class="access-control<?= $id === 'registrationEmail' ? ' access-control-wide' : '' ?>">
        <label for="<?= $escape($id) ?>"><?= $escape($label) ?> <span class="access-required" aria-hidden="true">*</span></label>
        <div class="ms-field">
            <span class="access-field-icon <?= $icon === 'building' ? 'access-field-icon-emphasis' : '' ?>" aria-hidden="true">
                <i class="fa-solid fa-<?= $escape($icon) ?>"></i>
            </span>
            <input<?php foreach ($attributes as $attribute => $value): ?> <?= $escape($attribute) ?>="<?= $escape($value) ?>"<?php endforeach; ?> required>
            <?php if ($type === 'password'): ?>
                <button class="ms-tool password-toggle" data-access-password type="button"
                        aria-label="Mostrar contraseña" aria-controls="<?= $escape($id) ?>" title="Mostrar contraseña">
                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                </button>
            <?php endif; ?>
        </div>
    </div>
    <?php
}
