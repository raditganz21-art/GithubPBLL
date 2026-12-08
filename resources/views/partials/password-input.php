<?php
$id = $id ?? 'password';
$name = $name ?? 'password';
$label = $label ?? 'Password';
$placeholder = $placeholder ?? 'Masukkan password';
$required = $required ?? true;
$autocomplete = $autocomplete ?? 'current-password';
?>
<div class="filter-group">
    <label class="filter-label" for="<?= e($id) ?>"><?= e($label) ?></label>
    <div class="password-field-wrap">
        <input
            type="password"
            id="<?= e($id) ?>"
            name="<?= e($name) ?>"
            class="glass-input"
            placeholder="<?= e($placeholder) ?>"
            autocomplete="<?= e($autocomplete) ?>"
            <?= $required ? 'required' : '' ?>
        >
        <button
            type="button"
            class="password-toggle-btn"
            data-password-toggle="<?= e($id) ?>"
            aria-label="Tampilkan password"
            aria-pressed="false"
        >
            <svg data-eye-open width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
            <svg data-eye-closed style="display:none" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                <line x1="1" y1="1" x2="23" y2="23"/>
            </svg>
        </button>
    </div>
</div>