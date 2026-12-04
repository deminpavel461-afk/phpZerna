<form class="admin__form" method="post" data-admin-form>
    <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
    <h2 class="admin__form-title">Данные подкатегории</h2>
    <p class="admin__subcategory-category">Категория «<?= escape($categoryName) ?>»</p>
    <div class="admin__fields admin__fields--subcategory">
        <div class="admin__field">
            <label for="name">Название</label>
            <input id="name" name="name" maxlength="80" required value="<?= escape($group['name']) ?>"
                <?= isset($errors['name']) ? 'aria-invalid="true" aria-describedby="name-error"' : '' ?>>
            <?php if (isset($errors['name'])): ?><p class="admin__field-error" id="name-error"><?= escape($errors['name']) ?></p><?php endif; ?>
        </div>
        <div class="admin__field">
            <label for="position">Порядок показа</label>
            <input id="position" name="position" type="number" min="0" max="99999" required value="<?= escape($group['position']) ?>"
                aria-describedby="position-help<?= isset($errors['position']) ? ' position-error' : '' ?>"
                <?= isset($errors['position']) ? 'aria-invalid="true"' : '' ?>>
            <p id="position-help">Подкатегории с меньшим числом показываются первыми.</p>
            <?php if (isset($errors['position'])): ?><p class="admin__field-error" id="position-error"><?= escape($errors['position']) ?></p><?php endif; ?>
        </div>
    </div>
    <div class="admin__actions">
        <button class="admin__button" type="submit">Сохранить</button>
        <a href="<?= escape($listUrl) ?>">К меню</a>
    </div>
</form>
