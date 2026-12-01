<?php if ($message !== ''): ?><p class="admin__notice" role="alert"><?= escape($message) ?></p><?php endif; ?>
<form class="admin__form" method="post">
    <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
    <input type="hidden" name="revision" value="<?= escape($revision) ?>">
    <div class="admin__field">
        <label for="provider">Почтовый сервис</label>
        <select id="provider" name="provider" aria-describedby="provider-help<?= isset($errors['provider']) ? ' provider-error' : '' ?>"
            <?= isset($errors['provider']) ? 'aria-invalid="true"' : '' ?>>
            <?php foreach ($providers as $key => $label): ?>
                <option value="<?= escape($key) ?>" <?= $fields['provider'] === $key ? 'selected' : '' ?>><?= escape($label) ?></option>
            <?php endforeach; ?>
        </select>
        <p id="provider-help">Яндекс подключается по TLS на порту 465. Gmail использует STARTTLS на порту 587.</p>
        <?php if (isset($errors['provider'])): ?><p id="provider-error" class="admin__field-error"><?= escape($errors['provider']) ?></p><?php endif; ?>
    </div>
    <div class="admin__fields">
        <?php foreach (['sender' => 'Ящик отправителя', 'recipient' => 'Ящик сотрудников'] as $key => $label): ?>
            <div class="admin__field">
                <label for="<?= escape($key) ?>"><?= escape($label) ?></label>
                <input id="<?= escape($key) ?>" name="<?= escape($key) ?>" type="email" maxlength="254" autocomplete="off"
                    value="<?= escape($fields[$key]) ?>" <?= isset($errors[$key]) ? 'aria-invalid="true" aria-describedby="' . escape($key) . '-error"' : '' ?>>
                <?php if (isset($errors[$key])): ?><p id="<?= escape($key) ?>-error" class="admin__field-error"><?= escape($errors[$key]) ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="admin__field">
        <label for="smtp_password">Пароль приложения</label>
        <input id="smtp_password" name="smtp_password" type="password" maxlength="128" autocomplete="new-password"
            aria-describedby="smtp-password-help<?= isset($errors['smtp_password']) ? ' smtp-password-error' : '' ?>"
            <?= isset($errors['smtp_password']) ? 'aria-invalid="true"' : '' ?>>
        <p id="smtp-password-help">Создайте пароль приложения в почтовом аккаунте. Для Gmail нужна двухэтапная аутентификация.
            <?= $hasPassword ? 'Оставьте поле пустым, чтобы сохранить пароль текущего ящика.' : '' ?></p>
        <?php if (isset($errors['smtp_password'])): ?><p id="smtp-password-error" class="admin__field-error"><?= escape($errors['smtp_password']) ?></p><?php endif; ?>
    </div>
    <div class="admin__actions">
        <button class="admin__button" name="action" value="save" type="submit">Сохранить настройки</button>
    </div>
</form>
<section aria-labelledby="mail-status">
    <h2 id="mail-status">Проверка отправки</h2>
    <p>В очереди писем: <?= escape($pendingCount) ?>.</p>
    <?php if ($lastFailure !== ''): ?><p><?= escape($lastFailure) ?> Очередь повторит отправку автоматически.</p><?php endif; ?>
    <?php if ($failedCount > 0): ?>
        <p>Отправка прекращена для <?= escape($failedCount) ?> писем. Последняя ошибка: <?= escape($lastPermanentFailure) ?></p>
    <?php endif; ?>
    <?php if ($configured): ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
            <button class="admin__button admin__button--quiet" name="action" value="test" type="submit">Отправить тестовое письмо сотрудникам</button>
        </form>
    <?php else: ?>
        <p>Сохраните настройки, чтобы отправить тестовое письмо.</p>
    <?php endif; ?>
</section>
