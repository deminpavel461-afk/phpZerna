<div class="admin__form-grid">
<form class="admin__form" action="/admin/password" method="post" data-admin-form novalidate>
    <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
    <h2 class="admin__form-title">Изменить пароль</h2>
    <?php foreach (['current_password' => 'Текущий пароль', 'new_password' => 'Новый пароль', 'confirm_password' => 'Повторите новый пароль'] as $field => $label): ?>
        <?php
            $description = $field === 'new_password' ? ['new-password-help'] : [];
            if (isset($errors[$field])) $description[] = $field . '-error';
        ?>
        <div class="admin__field">
            <label for="<?= escape($field) ?>"><?= escape($label) ?></label>
            <div class="admin__password">
                <input type="password" id="<?= escape($field) ?>" name="<?= escape($field) ?>" required
                autocomplete="<?= $field === 'current_password' ? 'current-password' : 'new-password' ?>"
                <?= $description ? 'aria-describedby="' . escape(implode(' ', $description)) . '"' : '' ?>
                <?= isset($errors[$field]) ? 'aria-invalid="true"' : '' ?>>
                <button class="admin__button admin__button--quiet" type="button" data-show-password
                    aria-controls="<?= escape($field) ?>" hidden>Показать пароль</button>
            </div>
            <?php if ($field === 'new_password'): ?><p id="new-password-help">От 12 до 256 символов.</p><?php endif; ?>
            <?php if (isset($errors[$field])): ?><p class="admin__field-error" id="<?= escape($field) ?>-error"><?= escape($errors[$field]) ?></p><?php endif; ?>
        </div>
    <?php endforeach; ?>
    <div><button class="admin__button" type="submit">Изменить пароль</button></div>
</form>
<aside class="admin__panel" aria-labelledby="password-sessions">
    <h2 id="password-sessions">После смены пароля</h2>
    <p>Текущий сеанс останется активным. Другие сеансы завершатся.</p>
</aside>
</div>
