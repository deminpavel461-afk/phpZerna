<?php $reorder = $reorder ?? false; $uncategorized = $uncategorized ?? false; ?>
<?php if ($section === 'menu'): ?>
    <div class="admin__menu-columns" aria-hidden="true">
        <span>Позиция</span>
        <div><span>Цена</span><span>На сайте</span></div>
    </div>
<?php endif; ?>
<ul class="admin__items"<?php if ($reorder): ?> data-menu-reorder data-category="<?= escape($category) ?>"
    data-group="<?= escape($groupId) ?>" data-csrf="<?= escape($csrf) ?>"<?php endif; ?>>
    <?php foreach ($items as $item): ?>
        <?php
            $prices = $variants[$item['id']] ?? [];
            $status = !$item['visible'] ? 'hidden' : ($item['available'] ? 'available' : 'sold-out');
            $statusLabel = ['hidden' => 'Скрыта', 'available' => 'В наличии', 'sold-out' => 'Нет в наличии'][$status];
        ?>
        <li class="admin__item"<?php if ($section === 'menu'): ?> data-menu-item="<?= escape($item['id']) ?>" data-revision="<?= escape($item['revision']) ?>"<?php endif; ?><?php if ($reorder): ?> data-order-id="<?= escape($item['id']) ?>" data-position="<?= escape($item['position']) ?>"<?php endif; ?>>
            <?php if ($reorder): ?><span class="admin__drag-grip" aria-hidden="true" hidden><svg class="admin__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#grip-vertical"></use></svg></span><?php endif; ?>
            <div class="admin__item-main">
                <?php if ($section === 'menu'): ?>
                    <input class="admin__item-select" type="checkbox" data-menu-check aria-label="Выделить: <?= escape($item['name']) ?>" hidden>
                <?php endif; ?>
                <?php if ($uncategorized): ?><span class="admin__drag-grip" data-menu-grip aria-hidden="true" hidden><svg class="admin__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#grip-vertical"></use></svg></span><?php endif; ?>
                <?php if ($section === 'menu' && !empty($item['photo'])): ?>
                    <?php render('components/responsive-image', [
                        'image' => $item['photo'], 'imageClass' => 'admin__item-thumb', 'sizes' => '40px', 'alt' => '',
                    ]); ?>
                <?php endif; ?>
                <div>
                    <a class="admin__item-name" href="/admin/<?= escape($section) ?>/<?= escape($item['id']) ?><?= escape($categoryQuery) ?>"<?= $reorder || $uncategorized ? ' draggable="false"' : '' ?>><?= escape($item['name']) ?></a>
                    <?php if ($section === 'catalog'): ?>
                        <p><?= escape($categories[$item['category']]) ?> · <?= $prices ? 'от ' : '' ?><?= escape(rubles($prices ? min($prices) : $item['price'])) ?></p>
                    <?php elseif ($prices && $category !== 'bakery'): ?>
                        <p class="admin__item-volumes"><?= escape(implode(' / ', array_keys($prices))) ?> мл</p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="admin__item-actions">
                <?php if ($section === 'menu'): ?>
                    <span class="admin__item-price"><?= $prices ? 'от ' : '' ?><?= escape(rubles($prices ? min($prices) : $item['price'])) ?></span>
                <?php endif; ?>
                <span<?php if ($section === 'menu'): ?> class="admin__item-status admin__item-status--<?= escape($status) ?>"<?php endif; ?>><?= escape($statusLabel) ?></span>
                <?php if ($section === 'menu'): ?>
                    <a class="admin__item-edit" href="/admin/menu/<?= escape($item['id']) ?><?= escape($categoryQuery) ?>" aria-label="Редактировать: <?= escape($item['name']) ?>"><svg class="admin__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#pencil"></use></svg><svg class="admin__icon" width="14" height="14" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#chevron-right"></use></svg></a>
                <?php endif; ?>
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
