<div class="admin__actions">
    <a class="admin__button" href="/admin/blog/new">Добавить статью</a>
    <a href="/blog">Открыть блог</a>
</div>
<?php if ($articles): ?>
    <ul class="admin__items" data-blog-reorder data-reorder-url="/admin/blog/reorder" data-csrf="<?= escape($csrf) ?>">
        <?php foreach ($articles as $slug => $item): ?>
            <li class="admin__item" id="article-<?= escape($item['id']) ?>"
                data-order-id="<?= escape($item['id']) ?>" data-position="<?= escape($item['position']) ?>" data-revision="<?= escape($item['revision']) ?>">
                <span class="admin__drag-grip" aria-hidden="true" hidden><svg class="admin__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#grip-vertical"></use></svg></span>
                <div class="admin__item-main">
                    <div>
                        <a class="admin__item-name" href="/admin/blog/<?= escape($item['id']) ?>" draggable="false"><?= escape($item['title']) ?></a>
                        <p class="admin__item-volumes"><?= escape($categories[$item['category']]) ?> · Порядок <span data-order-position><?= escape($item['position']) ?></span></p>
                    </div>
                </div>
                <div class="admin__item-actions">
                    <span class="admin__item-status admin__item-status--<?= $item['published'] ? 'available' : 'sold-out' ?>"><?= $item['published'] ? 'Опубликована' : 'Черновик' ?></span>
                    <form class="admin__item-order" method="post" action="/admin/blog">
                        <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
                        <input type="hidden" name="id" value="<?= escape($item['id']) ?>">
                        <input type="hidden" name="revision" value="<?= escape($item['revision']) ?>">
                        <button class="admin__button admin__button--quiet" type="submit" name="move" value="up" data-order-step="up"
                            aria-label="Выше: <?= escape($item['title']) ?>" <?= $slug === array_key_first($articles) ? 'disabled' : '' ?>>↑ Выше</button>
                        <button class="admin__button admin__button--quiet" type="submit" name="move" value="down" data-order-step="down"
                            aria-label="Ниже: <?= escape($item['title']) ?>" <?= $slug === array_key_last($articles) ? 'disabled' : '' ?>>↓ Ниже</button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="admin__order-status" role="status"></p>
<?php else: ?>
    <p class="admin__empty">Статей пока нет.</p>
<?php endif; ?>
