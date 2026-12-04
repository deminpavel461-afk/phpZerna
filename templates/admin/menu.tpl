<?php $uncategorized = $selectedCategory === 'uncategorized'; ?>
<?php $hasGroups = in_array($selectedCategory, $categoriesWithGroups, true); ?>
<div class="admin__menu-heading">
    <p>Позиции, цены и порядок показа на сайте</p>
    <div class="admin__actions">
        <a class="admin__button admin__button--quiet" href="/#menu"><svg class="admin__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#arrow-up-right"></use></svg>Открыть на сайте</a>
        <a class="admin__button admin__button--quiet" href="/admin/menu/import<?= $uncategorized ? '' : escape($menuQuery) ?>"><svg class="admin__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#list-plus"></use></svg>Добавить списком</a>
        <a class="admin__button" href="/admin/menu/new<?= $uncategorized ? '' : escape($menuQuery) ?>"><svg class="admin__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#plus"></use></svg>Добавить позицию</a>
    </div>
</div>
<div class="admin__menu-layout" data-menu-actions data-category="<?= escape($selectedCategory) ?>" data-csrf="<?= escape($csrf) ?>">
    <div class="admin__menu-navigation" data-admin-drawer>
        <button class="admin__button admin__button--quiet" type="button" aria-haspopup="dialog"
            aria-controls="menu-categories-panel" data-drawer-open hidden>Категории меню</button>
        <div data-drawer-home>
            <nav class="admin__menu-tree" aria-labelledby="menu-categories" data-drawer-content>
                <h2 id="menu-categories">Категории</h2>
                <ul class="admin__categories">
                    <?php foreach ($categories as $key => $label): ?>
                        <li>
                            <a class="admin__category<?= $key === $selectedCategory ? ' admin__category--expanded' : '' ?>"
                                href="<?= escape($categoryLinks[$key]) ?>" data-menu-destination="<?= escape($key) ?>">
                                <svg class="admin__icon" width="17" height="17" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#<?= escape(['coffee' => 'coffee', 'bakery' => 'croissant', 'desserts' => 'cake-slice'][$key]) ?>"></use></svg>
                                <?= escape($label) ?>
                                <span class="admin__menu-count"><?= escape($categoryCounts[$key] ?? 0) ?></span>
                                <?php if (in_array($key, $categoriesWithGroups, true)): ?>
                                    <svg class="admin__icon" width="14" height="14" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#<?= $key === $selectedCategory ? 'chevron-down' : 'chevron-right' ?>"></use></svg>
                                <?php endif; ?>
                            </a>
                            <?php if ($key === $selectedCategory && $hasGroups): ?>
                                <ul class="admin__menu-subcategories">
                                    <?php foreach ($groups as $option): ?>
                                        <li><a class="admin__category admin__category--subgroup"
                                            href="<?= escape($groupLinks[$option['id']]) ?>"<?= $option['id'] === $group['id'] ? ' aria-current="page"' : '' ?>>
                                            <svg class="admin__icon" width="14" height="14" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#corner-down-right"></use></svg><span><?= escape($option['name']) ?></span>
                                            <span class="admin__menu-count"><?= count($option['items'] ?? []) ?></span>
                                        </a></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                    <?php if ($uncategorizedCount): ?>
                        <li><a class="admin__category" href="/admin/menu?category=uncategorized&amp;group=0"<?= $uncategorized ? ' aria-current="page"' : '' ?>>
                            Без категории <span class="admin__menu-count"><?= escape($uncategorizedCount) ?></span>
                        </a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
        <dialog class="admin__drawer" id="menu-categories-panel" aria-label="Категории меню" data-drawer-dialog>
            <form class="admin__drawer-close" method="dialog">
                <button class="admin__button admin__button--quiet" type="submit" autofocus>Закрыть</button>
            </form>
        </dialog>
    </div>
    <div class="admin__menu-content">
        <section class="admin__menu-group admin__menu-group--overview" aria-labelledby="menu-group-title">
            <?php if ($hasGroups): ?>
                <p class="admin__menu-category-name"><a href="<?= escape($categoryLinks[$selectedCategory]) ?>"><?= escape($categoryName) ?></a> <span aria-hidden="true">›</span> <?= escape($group['name']) ?></p>
            <?php endif; ?>
            <div class="admin__menu-group-header">
                <h2 id="menu-group-title"><?= escape($hasGroups ? $group['name'] : $categoryName) ?> <span class="admin__menu-count">Позиций: <?= count($group['items'] ?? []) ?></span></h2>
            </div>
            <div class="admin__menu-toolbar">
            <form class="admin__menu-search" method="get" action="/admin/menu">
                <input type="hidden" name="category" value="<?= escape($selectedCategory) ?>">
                <input type="hidden" name="group" value="<?= escape($group['id']) ?>">
                <div class="admin__field">
                    <label class="admin__search-label" for="menu-search">Поиск по названию</label>
                    <input type="search" id="menu-search" name="q" value="<?= escape($search) ?>" maxlength="120" placeholder="Поиск по названию">
                </div>
                <button class="admin__search-submit" type="submit" aria-label="Найти"><svg class="admin__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#search"></use></svg></button>
                <?php if ($search !== ''): ?><a href="/admin/menu<?= escape($menuQuery) ?>">Сбросить</a><?php endif; ?>
            </form>
            <div class="admin__actions" data-menu-selection hidden>
                <button class="admin__button admin__button--quiet" type="button" data-menu-select aria-expanded="false"><svg class="admin__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#square-check"></use></svg><span data-menu-select-label>Выделить</span></button>
                <button class="admin__button admin__button--quiet" type="button" data-menu-select-all hidden>Выбрать все</button>
                <button class="admin__button admin__button--quiet admin__button--danger" type="button" data-menu-delete disabled hidden>Удалить</button>
                <span data-menu-count role="status"></span>
            </div>
                <?php if (!$uncategorized): ?>
                    <a class="admin__button admin__button--quiet" href="/admin/menu/subcategories/new<?= escape($menuQuery) ?>"><svg class="admin__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#plus"></use></svg>Добавить подкатегорию</a>
                <?php endif; ?>
            </div>
        </section>
        <section class="admin__menu-group admin__menu-group--positions" aria-labelledby="menu-positions-title">
            <div class="admin__menu-group-header">
                <h2 id="menu-positions-title">Позиции <span class="admin__menu-count"><?= count($items) ?></span></h2>
                <div class="admin__actions">
                    <?php if ($group['id']): ?>
                        <a class="admin__button admin__button--quiet" href="/admin/menu/subcategories/<?= escape($group['id']) ?><?= escape($menuQuery) ?>"><svg class="admin__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#settings"></use></svg>Настроить</a>
                    <?php endif; ?>
                    <?php if (!$uncategorized): ?>
                        <a class="admin__button admin__button--quiet admin__button--add-position" href="/admin/menu/new<?= escape($menuQuery) ?>"><svg class="admin__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#plus"></use></svg>Добавить позицию</a>
                    <?php endif; ?>
                </div>
            </div>
            <p class="admin__menu-status" data-menu-status role="status"></p>
            <dialog class="admin__dialog" data-menu-confirm aria-labelledby="menu-delete-title" aria-describedby="menu-delete-description">
                <h2 id="menu-delete-title">Удалить выбранные позиции?</h2>
                <p id="menu-delete-description"><span data-menu-delete-count></span> Они будут удалены из меню.</p>
                <form class="admin__actions" method="dialog">
                    <button class="admin__button admin__button--quiet" value="cancel" autofocus>Отмена</button>
                    <button class="admin__button admin__button--danger" value="delete">Удалить</button>
                </form>
            </dialog>
            <?php if ($items): ?>
                <?php if ($uncategorized): ?><p class="admin__menu-hint" data-menu-drag-hint hidden>Перетащите позицию на название категории или выберите категорию при редактировании.</p><?php endif; ?>
                <?php render('admin/item-list', [
                    'items' => $items, 'section' => 'menu', 'variants' => $variants, 'categories' => $categories,
                    'categoryQuery' => $menuQuery, 'reorder' => !$uncategorized && $search === '' && count($items) > 1,
                    'groupId' => $group['id'], 'category' => $selectedCategory, 'csrf' => $csrf, 'uncategorized' => $uncategorized,
                ]); ?>
            <?php else: ?>
                <p class="admin__empty"><?= $search === '' ? 'В этой группе пока нет позиций.' : 'По этому запросу в выбранной группе ничего не найдено.' ?></p>
            <?php endif; ?>
        </section>
    </div>
</div>
