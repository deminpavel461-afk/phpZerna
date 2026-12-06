<div class="admin__blog-editor" data-blog-editor>
<form class="admin__form admin__panel" method="post" enctype="multipart/form-data" data-admin-form data-blog-form>
    <a href="#blog-live-preview" data-blog-preview-link hidden>К живому предпросмотру</a>
    <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
    <input type="hidden" name="revision" value="<?= escape($revision) ?>">
    <?php if ($current['id'] !== null): ?>
        <p>Адрес статьи <code>/blog/<?= escape($current['slug']) ?></code></p>
    <?php endif; ?>
    <?php
    $fields = [
        'slug' => ['Адрес статьи (латинские буквы, цифры и дефисы)', 80, 0, true],
        'title' => ['Заголовок статьи', 140, 0, true],
        'summary' => ['Анонс', 300, 3, true],
        'intro' => ['Текст статьи', 10000, 8, true],
        'heading' => ['Подзаголовок второй части', 140, 0, false],
        'body' => ['Текст второй части', 20000, 8, false],
        'alt' => ['Описание обложки', 180, 0, false],
    ];
    if ($current['id'] !== null) unset($fields['slug']);
    ?>
    <?php foreach ($fields as $key => [$label, $limit, $rows, $required]): ?>
        <?php $attributes = (isset($errors[$key]) ? 'aria-invalid="true" aria-describedby="' . escape($key) . '-error"' : '') . ($required ? ' required' : ''); ?>
        <div class="admin__field">
            <label for="<?= escape($key) ?>"><?= escape($label) ?></label>
            <?php if ($rows): ?>
                <textarea id="<?= escape($key) ?>" name="<?= escape($key) ?>" rows="<?= escape($rows) ?>" maxlength="<?= escape($limit) ?>" <?= $attributes ?>><?= escape($article[$key]) ?></textarea>
            <?php else: ?>
                <input id="<?= escape($key) ?>" name="<?= escape($key) ?>" value="<?= escape($article[$key]) ?>"
                    maxlength="<?= escape($limit) ?>" <?= $key === 'slug' ? 'pattern="[a-z0-9]+(?:\x2d[a-z0-9]+)*"' : '' ?> <?= $attributes ?>>
            <?php endif; ?>
            <?php if (isset($errors[$key])): ?><p class="admin__field-error" id="<?= escape($key) ?>-error"><?= escape($errors[$key]) ?></p><?php endif; ?>
        </div>
    <?php endforeach; ?>
    <div class="admin__field">
        <label for="category">Рубрика</label>
        <select id="category" name="category" <?= isset($errors['category']) ? 'aria-invalid="true" aria-describedby="category-error"' : '' ?>>
            <option value="">Выберите рубрику</option>
            <?php foreach ($categories as $key => $label): ?>
                <option value="<?= escape($key) ?>" <?= $article['category'] === $key ? 'selected' : '' ?>><?= escape($label) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['category'])): ?><p class="admin__field-error" id="category-error"><?= escape($errors['category']) ?></p><?php endif; ?>
    </div>
    <div class="admin__field">
        <label for="new_category">Новая рубрика</label>
        <input id="new_category" name="new_category" maxlength="80" value="<?= escape($article['new_category'] ?? '') ?>"
            aria-describedby="new-category-help<?= isset($errors['new_category']) ? ' new-category-error' : '' ?>"
            <?= isset($errors['new_category']) ? 'aria-invalid="true"' : '' ?>>
        <p id="new-category-help">Если заполнить это поле, статья попадёт в указанную рубрику вместо выбранной выше.</p>
        <?php if (isset($errors['new_category'])): ?><p class="admin__field-error" id="new-category-error"><?= escape($errors['new_category']) ?></p><?php endif; ?>
    </div>
    <div class="admin__field">
        <label for="topic">Тема статьи</label>
        <input id="topic" name="topic" list="blog-topics" maxlength="120" value="<?= escape($article['topic']) ?>"
            aria-describedby="topic-help<?= isset($errors['topic']) ? ' topic-error' : '' ?>"
            <?= isset($errors['topic']) ? 'aria-invalid="true"' : '' ?>>
        <datalist id="blog-topics">
            <?php foreach ($topics as $topic): ?><option value="<?= escape($topic) ?>"></option><?php endforeach; ?>
        </datalist>
        <p id="topic-help">Выберите тему из подсказок или напишите свою. Это поле можно оставить пустым.</p>
        <?php if (isset($errors['topic'])): ?><p class="admin__field-error" id="topic-error"><?= escape($errors['topic']) ?></p><?php endif; ?>
    </div>
    <div class="admin__field">
        <label for="related">Статья по теме</label>
        <select id="related" name="related" <?= isset($errors['related']) ? 'aria-invalid="true" aria-describedby="related-error"' : '' ?>>
            <option value="">Без ссылки</option>
            <?php foreach ($articles as $slug => $item): ?>
                <?php if ($item['id'] !== $current['id']): ?>
                    <option value="<?= escape($slug) ?>" <?= $item['published'] ? 'data-blog-published' : '' ?> <?= $article['related'] === $slug ? 'selected' : '' ?>><?= escape($item['title']) ?></option>
                <?php endif; ?>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['related'])): ?><p class="admin__field-error" id="related-error"><?= escape($errors['related']) ?></p><?php endif; ?>
    </div>
    <div class="admin__field">
        <label for="position">Порядок показа</label>
        <input id="position" name="position" type="number" min="0" max="99999" required value="<?= escape($article['position']) ?>"
            aria-describedby="position-help<?= isset($errors['position']) ? ' position-error' : '' ?>" <?= isset($errors['position']) ? 'aria-invalid="true"' : '' ?>>
        <p id="position-help">Чем меньше число, тем выше статья. Первая опубликованная статья становится главной.</p>
        <?php if (isset($errors['position'])): ?><p class="admin__field-error" id="position-error"><?= escape($errors['position']) ?></p><?php endif; ?>
    </div>
    <div class="admin__field">
        <label for="image">Обложка</label>
        <?php if ($cover): ?>
            <?php render('components/responsive-image', ['image' => $cover, 'imageClass' => 'admin__preview', 'sizes' => '160px', 'alt' => 'Текущая обложка']); ?>
        <?php endif; ?>
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
            aria-describedby="image-help<?= isset($errors['image']) ? ' image-error' : '' ?>" <?= isset($errors['image']) ? 'aria-invalid="true"' : '' ?>>
        <p id="image-help">JPEG, PNG или WebP до 8 МБ.</p>
        <?php if (isset($errors['image'])): ?><p class="admin__field-error" id="image-error"><?= escape($errors['image']) ?></p><?php endif; ?>
    </div>
    <label class="admin__check"><input type="checkbox" name="published" value="1" <?= $article['published'] ? 'checked' : '' ?>> Опубликовать на сайте</label>
    <div class="admin__actions">
        <button class="admin__button" type="submit">Сохранить статью</button>
        <button class="admin__button admin__button--quiet" type="submit" formtarget="_blank" formnovalidate
            formaction="/admin/blog/<?= escape($current['id'] ?? 'new') ?>/preview"
            aria-describedby="blog-preview-help">Предпросмотр</button>
        <a class="admin__button admin__button--quiet" href="/admin/blog">К списку статей</a>
        <?php if ($current['published']): ?><a href="/blog/<?= escape($current['slug']) ?>">Открыть статью</a><?php endif; ?>
    </div>
    <p id="blog-preview-help">Предпросмотр откроется в новой вкладке. Новая обложка появится после сохранения.</p>
</form>
<?php render('admin/blog-live-preview', compact('article', 'cover', 'categories', 'previewCards')); ?>
</div>
