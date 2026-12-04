<form class="admin__form admin__form-grid" method="post" enctype="multipart/form-data" data-admin-form>
    <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
    <input type="hidden" name="revision" value="<?= escape($revision) ?>">
    <section class="admin__panel admin__form-column" aria-labelledby="contacts-address">
    <h2 id="contacts-address">Адрес и телефон</h2>
    <div class="admin__fields">
        <?php $fields = [
            'city' => ['Город', 'text', 'required maxlength="250"'],
            'street' => ['Улица и дом', 'text', 'required maxlength="250"'],
            'short_address' => ['Короткий адрес для первого экрана', 'text', 'required maxlength="250"'],
            'landmark' => ['Ориентир', 'text', 'maxlength="250"'],
            'phone' => ['Телефон', 'tel', 'maxlength="25"'],
            'map_url' => ['Ссылка на маршрут', 'url', 'required maxlength="2000"'],
        ]; ?>
        <?php foreach ($fields as $key => [$label, $type, $constraints]): ?>
            <div class="admin__field">
                <label for="<?= escape($key) ?>"><?= escape($label) ?></label>
                <input id="<?= escape($key) ?>" name="<?= escape($key) ?>" type="<?= escape($type) ?>" <?= $constraints ?>
                    value="<?= escape($contacts[$key]) ?>" <?= isset($errors[$key]) ? 'aria-invalid="true" aria-describedby="' . escape($key) . '-error"' : '' ?>>
                <?php if (isset($errors[$key])): ?><p class="admin__field-error" id="<?= escape($key) ?>-error"><?= escape($errors[$key]) ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="admin__field">
        <h3>Схема проезда</h3>
        <label for="map_image">Изображение карты</label>
        <?php if ($mapPreview): ?>
            <?php render('components/responsive-image', [
                'image' => $mapPreview, 'imageClass' => 'admin__preview admin__preview--map',
                'alt' => 'Текущая схема проезда',
                'sizes' => 'auto, (max-width: 398px) calc(100vw - 66px), (max-width: 34rem) 332px, 226px',
            ]); ?>
        <?php endif; ?>
        <input id="map_image" type="file" name="map_image" accept="image/jpeg,image/png,image/webp" aria-describedby="map-image-help<?= isset($errors['map_image']) ? ' map-image-error' : '' ?>"
            <?= isset($errors['map_image']) ? 'aria-invalid="true"' : '' ?>>
        <p id="map-image-help">JPEG, PNG или WebP до 8 МБ. При переезде обновите схему и ссылку.</p>
        <?php if (isset($errors['map_image'])): ?><p class="admin__field-error" id="map-image-error"><?= escape($errors['map_image']) ?></p><?php endif; ?>
    </div>
    </section>
    <fieldset class="admin__fieldset admin__panel" aria-describedby="hours-help">
        <legend>Часы работы</legend>
        <p id="hours-help">Для выходного оставьте оба поля пустыми. Если время закрытия раньше открытия, кофейня работает до следующего дня.</p>
        <?php foreach ($days as $day => $label): ?>
            <fieldset class="admin__day">
                <legend><?= escape($label) ?></legend>
                <div class="admin__fields">
                    <label for="opens_<?= escape($day) ?>">Открытие
                        <input type="time" name="opens_<?= escape($day) ?>" id="opens_<?= escape($day) ?>" value="<?= escape($hours[$day]['opens']) ?>"
                            <?= isset($errors['opens_' . $day]) ? 'aria-invalid="true" aria-describedby="hours-error-' . escape($day) . '"' : '' ?>>
                    </label>
                    <label for="closes_<?= escape($day) ?>">Закрытие
                        <input type="time" name="closes_<?= escape($day) ?>" id="closes_<?= escape($day) ?>" value="<?= escape($hours[$day]['closes']) ?>">
                    </label>
                </div>
                <?php if (isset($errors['opens_' . $day])): ?><p class="admin__field-error" id="hours-error-<?= escape($day) ?>"><?= escape($errors['opens_' . $day]) ?></p><?php endif; ?>
            </fieldset>
        <?php endforeach; ?>
    </fieldset>
    <div class="admin__actions admin__form-footer">
        <button class="admin__button" type="submit">Сохранить</button>
        <a href="/#visit">Открыть на сайте</a>
    </div>
</form>
