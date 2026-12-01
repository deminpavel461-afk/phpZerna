<?php render('admin/orders-views', ['boardView' => false]); ?>
<div class="admin__orders-filters">
    <form class="admin__form" action="/admin/orders" method="get" aria-label="Поиск заказа">
        <div class="admin__order-filter-fields">
            <div class="admin__field">
                <label for="order-number">Номер заказа</label>
                <input id="order-number" name="number" type="number" min="1" step="1" inputmode="numeric" required
                    value="<?= escape($query['number']) ?>"<?= isset($errors['order-number']) ? ' aria-invalid="true"' : '' ?>>
            </div>
            <button class="admin__button" type="submit">Найти</button>
        </div>
    </form>
    <form class="admin__form" action="/admin/orders" method="get" aria-label="Фильтры заказов">
        <div class="admin__order-filter-fields">
            <div class="admin__field">
                <label for="orders-status">Статус</label>
                <select id="orders-status" name="status">
                    <?php foreach ($options as $key => $label): ?>
                        <option value="<?= escape($key) ?>"<?= $status === $key ? ' selected' : '' ?>><?= escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="admin__field">
                <label for="orders-from">С даты</label>
                <input id="orders-from" name="from" type="date" value="<?= escape($query['from']) ?>"<?= isset($errors['orders-from']) ? ' aria-invalid="true"' : '' ?>>
            </div>
            <div class="admin__field">
                <label for="orders-to">По дату</label>
                <input id="orders-to" name="to" type="date" value="<?= escape($query['to']) ?>"<?= isset($errors['orders-to']) ? ' aria-invalid="true"' : '' ?>>
            </div>
            <button class="admin__button" type="submit">Применить</button>
            <a href="/admin/orders">Сбросить</a>
        </div>
    </form>
</div>
<?php if ($orders): ?>
    <ul class="admin__order-list" aria-label="Список заказов">
        <?php foreach ($orders as $row): ?>
            <li class="admin__order-row">
                <a href="/admin/orders/<?= escape($row['id']) ?>" aria-label="Заказ №<?= escape($row['id']) ?>">№<?= escape($row['id']) ?></a>
                <span><?= escape($row['first_name'] . ' ' . $row['last_name']) ?></span>
                <time datetime="<?= escape(gmdate(DATE_ATOM, (int) $row['created_at'])) ?>"><?= escape($row['display_time']) ?></time>
                <strong title="<?= $row['delivery_fee'] === null ? 'Сумма позиций' : 'Сумма с доставкой' ?>"><?= escape(rubles($row['subtotal'] + ($row['delivery_fee'] ?? 0))) ?></strong>
                <span class="admin__order-status"><?= escape($options[$row['status']]) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($pageCount > 1): ?>
        <nav class="admin__actions" aria-label="Страницы заказов">
            <?php if ($previousUrl): ?><a href="<?= escape($previousUrl) ?>">Предыдущая</a><?php endif; ?>
            <span>Страница <?= escape($pageNumber) ?> из <?= escape($pageCount) ?></span>
            <?php if ($nextUrl): ?><a href="<?= escape($nextUrl) ?>">Следующая</a><?php endif; ?>
        </nav>
    <?php endif; ?>
<?php elseif (!$errors): ?>
    <p class="admin__empty"><?= $status === 'new' && $query['number'] === null && !$query['from'] && !$query['to']
        ? 'Новых заказов нет.' : 'Заказы по этим условиям не найдены.' ?></p>
<?php endif; ?>
