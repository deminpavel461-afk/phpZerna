<?php render('admin/orders-views', ['ordersView' => 'board']); ?>
<?php if ($feedback !== ''): ?><p class="admin__errors" role="alert"><?= escape($feedback) ?></p><?php endif; ?>
<nav class="admin-order-board__stages" aria-label="Этапы доставки">
    <?php foreach ($columns as $status => $column): ?>
        <a href="/admin/orders?view=board&amp;stage=<?= escape($status) ?>"<?= $status === $stage ? ' aria-current="page"' : '' ?>>
            <?= escape($column['label']) ?> <span><?= escape(count($column['orders'])) ?></span>
        </a>
    <?php endforeach; ?>
</nav>
<p class="admin-order-board__hint" data-board-hint hidden>Перетащите карточку в соседнюю колонку или воспользуйтесь кнопкой на карточке.</p>
<div class="admin-order-board" data-order-board>
    <?php foreach ($columns as $status => $column): ?>
        <section class="admin-order-board__column<?= $stage === $status ? ' admin-order-board__column--active' : '' ?>" data-board-column="<?= escape($status) ?>"
            aria-labelledby="orders-column-<?= escape($status) ?>">
            <h2 class="admin-order-board__heading" id="orders-column-<?= escape($status) ?>">
                <?= escape($column['label']) ?> <span class="admin-order-board__count"><?= escape(count($column['orders'])) ?></span>
            </h2>
            <?php if (!$column['orders']): ?>
                <p class="admin-order-board__empty">Нет заказов</p>
            <?php else: ?>
                <ul class="admin-order-board__list">
                    <?php foreach ($column['orders'] as $row): ?>
                        <li class="admin-order-board__card" id="order-<?= escape($row['id']) ?>" tabindex="-1"
                            <?php if (isset($columns[$column['next']])): ?>data-board-move="<?= escape($column['next']) ?>"<?php endif; ?>>
                            <div class="admin-order-board__card-meta">
                                <a href="/admin/orders/<?= escape($row['id']) ?>?from=board" aria-label="Заказ №<?= escape($row['id']) ?>" draggable="false">№<?= escape($row['id']) ?></a>
                                <strong title="<?= $row['delivery_fee'] === null ? 'Сумма позиций' : 'Сумма с доставкой' ?>"><?= escape(rubles($row['subtotal'] + ($row['delivery_fee'] ?? 0))) ?></strong>
                            </div>
                            <p class="admin-order-board__name"><?= escape($row['first_name'] . ' ' . $row['last_name']) ?></p>
                            <time class="admin-order-board__time" datetime="<?= escape(gmdate(DATE_ATOM, (int) $row['created_at'])) ?>"><?= escape($row['display_time']) ?></time>
                            <form method="post" action="/admin/orders/<?= escape($row['id']) ?>" data-admin-form>
                                <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
                                <input type="hidden" name="revision" value="<?= escape($row['revision']) ?>">
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="status" value="<?= escape($column['next']) ?>">
                                <input type="hidden" name="return_view" value="board">
                                <button class="admin__button admin__button--quiet admin-order-board__button" type="submit" data-board-submit
                                    aria-label="Заказ №<?= escape($row['id']) ?>. Статус «<?= escape($statuses[$column['next']]) ?>»">
                                    <?= escape($statuses[$column['next']]) ?>
                                </button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
