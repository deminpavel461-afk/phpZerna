<form class="admin__form admin__form--login" action="/admin/password" method="post" data-admin-form novalidate>
    <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
    <?php foreach (['current_password' => 'Текущий пароль', 'new_password' => 'Новый пароль', 'confirm_password' => 'Повторите новый пароль'] as $field => $label): ?>
        <?php
            $description = $field === 'new_password' ? ['new-password-help'] : [];
            if (isset($errors[$field])) $description[] = $field . '-error';
        ?>
        <div class="admin__field">
            <label for="<?= escape($field) ?>"><?= escape($label) ?></label>
            <input type="password" id="<?= escape($field) ?>" name="<?= escape($field) ?>" required
                autocomplete="<?= $field === 'current_password' ? 'current-password' : 'new-password' ?>"
                <?= $description ? 'aria-describedby="' . escape(implode(' ', $description)) . '"' : '' ?>
                <?= isset($errors[$field]) ? 'aria-invalid="true"' : '' ?>>
            <?php if ($field === 'new_password'): ?><p id="new-password-help">От 12 до 256 символов.</p><?php endif; ?>
            <?php if (isset($errors[$field])): ?><p class="admin__field-error" id="<?= escape($field) ?>-error"><?= escape($errors[$field]) ?></p><?php endif; ?>
        </div>
    <?php endforeach; ?>
    <div><button class="admin__button" type="submit">Изменить пароль</button></div>
</form>
