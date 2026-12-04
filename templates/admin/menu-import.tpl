<form class="admin__form admin__form-grid" method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
    <section class="admin__panel admin__form-column" aria-labelledby="batch-source-title">
    <h2 id="batch-source-title">Список для импорта</h2>
    <div class="admin__actions">
        <button class="admin__button<?= $preview ? ' admin__button--quiet' : '' ?>" type="submit" name="intent" value="preview">Проверить список</button>
        <a href="<?= escape($listUrl) ?>">К меню</a>
    </div>
    <div class="admin__field">
        <label for="batch-source">Позиции меню</label>
        <textarea class="admin__batch-source" id="batch-source" name="source" rows="6" required aria-describedby="batch-format<?= $messages ? ' batch-errors' : '' ?>"
            <?= $messages ? 'aria-invalid="true"' : '' ?>><?= "\n" . escape($source) ?></textarea>
        <div id="batch-format" class="admin__batch-format">
            <p>Вставьте до 100 строк из таблицы или разделите поля знаком <code>/</code>. Укажите название, категорию, подкатегорию и цену. Если подкатегории нет, поставьте <code>-</code>.</p>
            <p>Пятое поле — описание, шестое — имя файла фотографии. Оба необязательны. Если нужен файл без описания, оставьте пятое поле пустым.</p>
            <pre>Флэт уайт / Кофе / Кофе с молоком / 200=270, 300=320 / Двойной эспрессо с молоком / flat-white.jpg
Булочка с корицей / Выпечка / - / 170</pre>
        </div>
        <?php if ($messages): ?>
            <ul id="batch-errors" class="admin__field-error" role="alert">
                <?php foreach ($messages as $message): ?><li><?= escape($message) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <div class="admin__field">
        <label for="batch-photos">Фотографии</label>
        <input id="batch-photos" name="photos[]" type="file" multiple accept="image/jpeg,image/png,image/webp" aria-describedby="batch-photos-help">
        <p id="batch-photos-help">До 20 файлов JPEG, PNG или WebP общим размером до 8 МБ. Если имя файла в строке пустое, ищем фото с тем же названием, что и позиция, без учёта расширения и регистра. Новый набор заменяет загруженный.</p>
        <?php if ($files): ?>
            <p>Загружены: <?= escape(implode(', ', array_column($files, 'name'))) ?>.</p>
            <div><button class="admin__button admin__button--quiet" type="submit" name="intent" value="clear" formnovalidate>Убрать фотографии</button></div>
        <?php endif; ?>
    </div>
    <label class="admin__check"><input type="checkbox" name="visible" value="1" <?= $visible ? 'checked' : '' ?>> Сразу показать позиции на сайте</label>
    </section>
    <?php if ($preview): ?>
        <section class="admin__batch-preview admin__panel" aria-labelledby="batch-preview-title">
            <h2 id="batch-preview-title">Предпросмотр · <?= count($preview) ?></h2>
            <ul class="admin__items">
                <?php foreach ($preview as $row): ?>
                    <li class="admin__item">
                        <div>
                            <strong><?= escape($row['name']) ?></strong>
                            <p><?= escape($categories[$row['category']]) ?> · <?= escape($row['subcategory'] ?: 'Без подкатегории') ?></p>
                            <?php if ($row['description'] !== ''): ?><p><?= escape($row['description']) ?></p><?php endif; ?>
                        </div>
                        <?php if ($row['variants']): ?>
                            <ul class="admin__batch-prices">
                                <?php foreach ($row['variants'] as $volume => $price): ?>
                                    <li><?= escape($volume) ?> мл · <?= escape(rubles($price)) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <span><?= escape(rubles($row['price'])) ?></span>
                        <?php endif; ?>
                        <div class="admin__batch-photo">
                            <?php if ($row['photo']): ?>
                                <img src="/admin/menu/import/photo/<?= escape(pathinfo($row['photo']['path'], PATHINFO_FILENAME)) ?>" alt="" width="56" height="56" loading="lazy">
                                <span><?= escape($row['photo']['name']) ?></span>
                            <?php else: ?>
                                <span>Без фото</span>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <div class="admin__actions">
            <button class="admin__button" type="submit" name="intent" value="save">Сохранить пакет</button>
        </div>
        </section>
    <?php endif; ?>
</form>
