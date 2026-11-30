<?php
$categoryQuery = '?category=' . rawurlencode($selectedCategory);
$uncategorized = $selectedCategory === 'uncategorized';
$addQuery = $uncategorized ? '' : $categoryQuery;
?>
<div class="admin__actions">
    <a class="admin__button" href="/admin/menu/new<?= escape($addQuery) ?>">Добавить позицию</a>
    <a href="/admin/menu/import<?= escape($addQuery) ?>">Добавить списком</a>
    <?php if (!$uncategorized): ?><a href="/admin/menu/subcategories/new<?= escape($categoryQuery) ?>">Добавить подкатегорию</a><?php endif; ?>
    <a href="/#menu">Открыть на сайте</a>
</div>
<div class="admin__menu-layout" data-menu-actions data-category="<?= escape($selectedCategory) ?>" data-csrf="<?= escape($csrf) ?>">
    <nav aria-label="Категории меню">
        <ul class="admin__categories">
            <?php foreach ($categories as $key => $label): ?>
                <li><a class="admin__category" href="/admin/menu?category=<?= escape(rawurlencode($key)) ?>" data-menu-destination="<?= escape($key) ?>"
                    <?= $key === $selectedCategory ? 'aria-current="page"' : '' ?>><?= escape($label) ?></a></li>
            <?php endforeach; ?>
            <?php if ($hasUncategorized): ?>
                <li><a class="admin__category" href="/admin/menu?category=uncategorized" <?= $uncategorized ? 'aria-current="page"' : '' ?>>Без категории</a></li>
            <?php endif; ?>
        </ul>
    </nav>
    <div class="admin__menu-content">
        <form class="admin__menu-search" method="get" action="/admin/menu">
            <input type="hidden" name="category" value="<?= escape($selectedCategory) ?>">
            <div class="admin__field">
                <label for="menu-search">Поиск по названию</label>
                <input type="search" id="menu-search" name="q" value="<?= escape($search) ?>" maxlength="120">
            </div>
            <button class="admin__button admin__button--quiet" type="submit">Найти</button>
            <?php if ($search !== ''): ?><a href="/admin/menu<?= escape($categoryQuery) ?>">Сбросить</a><?php endif; ?>
        </form>
        <div class="admin__actions" data-menu-selection hidden>
            <button class="admin__button admin__button--quiet" type="button" data-menu-select aria-expanded="false">Выделить</button>
            <button class="admin__button admin__button--quiet" type="button" data-menu-select-all hidden>Выбрать все</button>
            <button class="admin__button admin__button--quiet admin__button--danger" type="button" data-menu-delete disabled hidden>Удалить</button>
            <span data-menu-count role="status"></span>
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
        <?php $hasResults = false; ?>
        <?php foreach ($groups as $group): ?>
            <?php
                $rows = $group['items'] ?? [];
                if (!$rows && ($search !== '' || !$group['id'])) continue;
                $hasResults = true;
                $heading = $group['name'] ?: 'Без подкатегории';
            ?>
            <section class="admin__menu-group" aria-labelledby="menu-group-<?= escape($group['id']) ?>">
                <div class="admin__menu-group-header">
                    <h2 id="menu-group-<?= escape($group['id']) ?>"><?= escape($heading) ?></h2>
                    <?php if ($group['id']): ?>
                        <div class="admin__actions">
                            <a href="/admin/menu/new<?= escape($categoryQuery . '&group=' . $group['id']) ?>" aria-label="Добавить позицию в подкатегорию «<?= escape($heading) ?>»">Добавить позицию</a>
                            <a href="/admin/menu/subcategories/<?= escape($group['id']) ?><?= escape($categoryQuery) ?>" aria-label="Настроить подкатегорию «<?= escape($heading) ?>»">Настроить</a>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if ($rows): ?>
                    <?php if ($uncategorized): ?><p class="admin__menu-hint" data-menu-drag-hint hidden>Перетащите позицию на название категории или выберите категорию при редактировании.</p><?php endif; ?>
                    <?php render('admin/item-list', [
                        'items' => $rows, 'section' => 'menu', 'variants' => $variants, 'categories' => $categories,
                        'categoryQuery' => $categoryQuery, 'reorder' => !$uncategorized && $search === '' && count($rows) > 1,
                        'groupId' => $group['id'], 'category' => $selectedCategory, 'csrf' => $csrf, 'uncategorized' => $uncategorized,
                    ]); ?>
                <?php else: ?>
                    <p class="admin__empty">В подкатегории пока нет позиций.</p>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
        <?php if (!$hasResults): ?><p class="admin__empty"><?= $search === '' ? 'В этой категории пока нет позиций.' : 'По этому запросу ничего не найдено.' ?></p><?php endif; ?>
    </div>
</div>
