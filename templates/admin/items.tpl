<div class="admin__actions">
    <a class="admin__button" href="/admin/catalog/new">Добавить товар</a>
    <?php if (in_array(1, array_column($items, 'visible'), true)): ?>
        <a href="/#catalog">Открыть на сайте</a>
    <?php endif; ?>
</div>
<?php if ($items): ?>
    <section class="admin__panel" aria-labelledby="catalog-items">
        <h2 id="catalog-items">Товары</h2>
        <?php render('admin/item-list', compact('items', 'section', 'variants', 'categories') + ['categoryQuery' => '']); ?>
    </section>
<?php else: ?>
    <p class="admin__empty">В этом разделе пока нет позиций.</p>
<?php endif; ?>
