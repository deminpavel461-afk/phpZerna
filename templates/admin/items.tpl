<div class="admin__actions">
    <a class="admin__button" href="/admin/catalog/new">Добавить позицию</a>
    <?php if (in_array(1, array_column($items, 'visible'), true)): ?>
        <a href="/#catalog">Открыть на сайте</a>
    <?php endif; ?>
</div>
<?php if ($items): ?>
    <?php render('admin/item-list', compact('items', 'section', 'variants', 'categories') + ['categoryQuery' => '']); ?>
<?php else: ?>
    <p class="admin__empty">В этом разделе пока нет позиций.</p>
<?php endif; ?>
