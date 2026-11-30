<?php $reorder = $reorder ?? false; $uncategorized = $uncategorized ?? false; ?>
<ul class="admin__items"<?php if ($reorder): ?> data-menu-reorder data-category="<?= escape($category) ?>"
    data-group="<?= escape($groupId) ?>" data-csrf="<?= escape($csrf) ?>"<?php endif; ?>>
    <?php foreach ($items as $item): ?>
        <?php $prices = $variants[$item['id']] ?? []; ?>
        <li class="admin__item"<?php if ($section === 'menu'): ?> data-menu-item="<?= escape($item['id']) ?>" data-revision="<?= escape($item['revision']) ?>"<?php endif; ?><?php if ($reorder): ?> data-order-id="<?= escape($item['id']) ?>" data-position="<?= escape($item['position']) ?>"<?php endif; ?>>
            <?php if ($reorder): ?><span class="admin__drag-grip" aria-hidden="true" hidden>⠿</span><?php endif; ?>
            <div class="admin__item-main">
                <?php if ($section === 'menu'): ?>
                    <input class="admin__item-select" type="checkbox" data-menu-check aria-label="Выделить: <?= escape($item['name']) ?>" hidden>
                <?php endif; ?>
                <?php if ($uncategorized): ?><span class="admin__drag-grip" data-menu-grip aria-hidden="true" hidden>⠿</span><?php endif; ?>
                <div>
                    <a class="admin__item-name" href="/admin/<?= escape($section) ?>/<?= escape($item['id']) ?><?= escape($categoryQuery) ?>"<?= $reorder || $uncategorized ? ' draggable="false"' : '' ?>><?= escape($item['name']) ?></a>
                    <p>
                        <?php if ($section === 'catalog'): ?><?= escape($categories[$item['category']]) ?> · <?php endif; ?>
                        <?= $prices ? 'от ' : '' ?><?= escape(rubles($prices ? min($prices) : $item['price'])) ?>
                    </p>
                </div>
            </div>
            <div class="admin__item-actions">
                <span><?= !$item['visible'] ? 'Скрыта' : ($item['available'] ? 'В наличии' : 'Нет в наличии') ?></span>
                <?php if ($reorder): ?>
                    <div class="admin__item-order" hidden>
                        <button class="admin__button admin__button--quiet" type="button" data-order-step="up"
                            aria-label="Переместить выше: <?= escape($item['name']) ?>">↑</button>
                        <button class="admin__button admin__button--quiet" type="button" data-order-step="down"
                            aria-label="Переместить ниже: <?= escape($item['name']) ?>">↓</button>
                    </div>
                <?php endif; ?>
            </div>
        </li>
    <?php endforeach; ?>
</ul>
<?php if ($reorder): ?><p class="admin__order-status" data-order-status role="status"></p><?php endif; ?>
