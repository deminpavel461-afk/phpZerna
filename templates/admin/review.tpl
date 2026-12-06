<form class="admin__form admin__panel" method="post" enctype="multipart/form-data" data-admin-form>
    <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
    <input type="hidden" name="revision" value="<?= escape($revision) ?>">

    <?php foreach (['author' => 'Имя гостя', 'source' => 'Источник (необязательно)'] as $key => $label): ?>
        <div class="admin__field">
            <label for="<?= escape($key) ?>"><?= escape($label) ?></label>
            <input id="<?= escape($key) ?>" name="<?= escape($key) ?>" type="text" maxlength="80" autocomplete="off"
                value="<?= escape($review[$key]) ?>" <?= $key === 'author' ? 'required' : '' ?>
                <?= isset($errors[$key]) ? 'aria-invalid="true" aria-describedby="' . escape($key) . '-error"' : '' ?>>
            <?php if (isset($errors[$key])): ?><p class="admin__field-error" id="<?= escape($key) ?>-error"><?= escape($errors[$key]) ?></p><?php endif; ?>
        </div>
    <?php endforeach; ?>

    <div class="admin__field">
        <label for="rating">Оценка</label>
        <select id="rating" name="rating" required <?= isset($errors['rating']) ? 'aria-invalid="true" aria-describedby="rating-error"' : '' ?>>
            <option value="">Выберите оценку</option>
            <?php for ($rating = 1; $rating <= 5; $rating++): ?>
                <option value="<?= $rating ?>" <?= (string) $review['rating'] === (string) $rating ? 'selected' : '' ?>><?= $rating ?> из 5</option>
            <?php endfor; ?>
        </select>
        <?php if (isset($errors['rating'])): ?><p class="admin__field-error" id="rating-error"><?= escape($errors['rating']) ?></p><?php endif; ?>
    </div>

    <div class="admin__field">
        <label for="body">Текст отзыва</label>
        <textarea id="body" name="body" rows="5" maxlength="600" required
            <?= isset($errors['body']) ? 'aria-invalid="true" aria-describedby="body-error"' : '' ?>><?= escape($review['body']) ?></textarea>
        <?php if (isset($errors['body'])): ?><p class="admin__field-error" id="body-error"><?= escape($errors['body']) ?></p><?php endif; ?>
    </div>

    <div class="admin__field">
        <label for="image"><?= $portrait ? 'Заменить фото' : 'Фото гостя (необязательно)' ?></label>
        <?php if ($portrait): ?>
            <?php render('components/responsive-image', [
                'image' => $portrait, 'imageClass' => 'admin__preview', 'sizes' => '160px', 'alt' => 'Текущее фото гостя',
            ]); ?>
        <?php endif; ?>
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
            aria-describedby="image-help<?= isset($errors['image']) ? ' image-error' : '' ?>"
            <?= isset($errors['image']) ? 'aria-invalid="true"' : '' ?>>
        <p id="image-help">JPEG, PNG или WebP до 8 МБ.</p>
        <?php if (isset($errors['image'])): ?><p class="admin__field-error" id="image-error"><?= escape($errors['image']) ?></p><?php endif; ?>
    </div>

    <label class="admin__check" for="published">
        <input id="published" type="checkbox" name="published" value="1" <?= $review['published'] ? 'checked' : '' ?>>
        Показывать на сайте
    </label>
    <div class="admin__actions">
        <button class="admin__button" type="submit">Сохранить отзыв</button>
        <a class="admin__button admin__button--quiet" href="/admin/reviews">К списку отзывов</a>
    </div>
</form>
