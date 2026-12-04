<form class="admin__form admin__form-grid" method="post" enctype="multipart/form-data" data-admin-form>
    <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
    <input type="hidden" name="revision" value="<?= escape($revision) ?>">
    <section class="admin__panel admin__form-column" aria-labelledby="admin-item-data">
    <h2 id="admin-item-data"><?= $section === 'menu' ? 'Данные позиции' : 'Данные товара' ?></h2>
    <div class="admin__fields">
        <?php $fields = [
            'name' => ['Название', 'text', 'required maxlength="120"'],
            'price' => [$section === 'menu' ? 'Цена без выбора объёма, ₽' : 'Цена, ₽', 'number', 'required min="0" max="9999999"'],
            'position' => ['Порядок показа', 'number', 'required min="0" max="99999"'],
        ]; ?>
        <?php foreach ($fields as $key => [$label, $type, $constraints]): ?>
            <div class="admin__field">
                <label for="<?= escape($key) ?>"><?= escape($label) ?></label>
                <input id="<?= escape($key) ?>" name="<?= escape($key) ?>" type="<?= escape($type) ?>" <?= $constraints ?>
                    value="<?= escape($item[$key]) ?>" <?= isset($errors[$key]) ? 'aria-invalid="true" aria-describedby="' . escape($key) . '-error"' : '' ?>>
                <?php if (isset($errors[$key])): ?><p class="admin__field-error" id="<?= escape($key) ?>-error"><?= escape($errors[$key]) ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <div class="admin__field">
            <label for="category">Категория</label>
            <select id="category" name="category" <?= isset($errors['category']) ? 'aria-invalid="true" aria-describedby="category-error"' : '' ?>>
                <?php if (!isset($categories[$item['category']])): ?><option value="" selected disabled>Выберите категорию</option><?php endif; ?>
                <?php foreach ($categories as $value => $label): ?>
                    <option value="<?= escape($value) ?>" <?= $item['category'] === $value ? 'selected' : '' ?>><?= escape($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category'])): ?><p class="admin__field-error" id="category-error"><?= escape($errors['category']) ?></p><?php endif; ?>
        </div>
        <?php if ($section === 'menu'): ?>
            <div class="admin__field">
                <label for="subcategory" data-subcategory-label>Подкатегория</label>
                <select id="subcategory-choice" data-subcategory-choice hidden aria-describedby="subcategory-help"></select>
                <input id="subcategory" name="subcategory" type="text" value="<?= escape($item['subcategory']) ?>"
                    autocomplete="off" data-subcategory-name
                    maxlength="80" list="subcategories-<?= escape(isset($categories[$item['category']]) ? $item['category'] : array_key_first($categories)) ?>"
                    aria-describedby="subcategory-help<?= isset($errors['subcategory']) ? ' subcategory-error' : '' ?>"
                    <?= isset($errors['subcategory']) ? 'aria-invalid="true"' : '' ?>>
                <p id="subcategory-help" data-subcategory-help>Выберите существующую или введите новую. Поле можно оставить пустым.</p>
                <?php if (isset($errors['subcategory'])): ?><p class="admin__field-error" id="subcategory-error"><?= escape($errors['subcategory']) ?></p><?php endif; ?>
                <?php foreach ($categories as $key => $label): ?>
                    <datalist id="subcategories-<?= escape($key) ?>">
                        <?php foreach ($subcategories[$key] ?? [] as $subcategory): ?>
                            <option value="<?= escape($subcategory['name']) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <div class="admin__field">
        <label for="description">Описание</label>
        <textarea id="description" name="description" rows="4" maxlength="800"
            <?= isset($errors['description']) ? 'aria-invalid="true" aria-describedby="description-error"' : '' ?>><?= escape($item['description']) ?></textarea>
        <?php if (isset($errors['description'])): ?><p class="admin__field-error" id="description-error"><?= escape($errors['description']) ?></p><?php endif; ?>
    </div>
    <?php if ($section === 'menu'): ?>
        <fieldset class="admin__fieldset" data-variants id="volume" tabindex="-1" aria-describedby="volume-help<?= isset($errors['volume']) ? ' volume-error' : '' ?>">
            <legend>Объёмы напитка</legend>
            <p id="volume-help">Если указаны объёмы, на сайте используются цены за выбранный объём. Пустую строку можно оставить.</p>
            <?php if (isset($errors['volume'])): ?><p class="admin__field-error" id="volume-error"><?= escape($errors['volume']) ?></p><?php endif; ?>
            <div class="admin__variants" data-variant-list>
                <?php foreach ($rows as [$volume, $price]): ?>
                    <div class="admin__variant" data-variant-row>
                        <label>Объём, мл<input name="volume[]" type="number" min="1" max="9999" value="<?= escape($volume) ?>"></label>
                        <label>Цена, ₽<input name="variant_price[]" type="number" min="0" max="9999999" value="<?= escape($price) ?>"></label>
                        <button class="admin__button admin__button--quiet" type="button" data-remove-variant hidden>Убрать</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="admin__button admin__button--quiet" type="button" data-add-variant hidden>Добавить объём</button>
        </fieldset>
    <?php endif; ?>
    </section>
    <div class="admin__form-column">
    <section class="admin__panel admin__form-column" aria-labelledby="admin-item-photo">
    <h2 id="admin-item-photo">Фото</h2>
    <div class="admin__field">
        <label for="image"><?= $item['image'] ? 'Заменить фото' : 'Фото' ?></label>
        <?php if ($itemPreview): ?>
            <?php render('components/responsive-image', [
                'image' => $itemPreview, 'imageClass' => 'admin__preview admin__preview--item',
                'alt' => 'Текущее фото позиции',
                'sizes' => 'auto, (max-width: 398px) calc(100vw - 66px), (max-width: 34rem) 332px, (max-width: 568px) calc(100vw - 66px), 502px',
            ]); ?>
        <?php endif; ?>
        <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="image-help<?= isset($errors['image']) ? ' image-error' : '' ?>"
            <?= isset($errors['image']) ? 'aria-invalid="true"' : '' ?>>
        <p id="image-help">JPEG, PNG или WebP до 8 МБ.</p>
        <?php if (isset($errors['image'])): ?><p class="admin__field-error" id="image-error"><?= escape($errors['image']) ?></p><?php endif; ?>
    </div>
    </section>
    <fieldset class="admin__fieldset admin__panel">
        <legend>Публикация</legend>
        <label class="admin__check"><input type="checkbox" name="visible" value="1" <?= $item['visible'] ? 'checked' : '' ?>> Показывать на сайте</label>
        <label class="admin__check"><input type="checkbox" name="available" value="1" <?= $item['available'] ? 'checked' : '' ?>> Есть в наличии</label>
    </fieldset>
    </div>
    <div class="admin__actions admin__form-footer">
        <button class="admin__button" type="submit">Сохранить</button>
        <a href="<?= escape($listUrl) ?>">К списку</a>
    </div>
</form>
