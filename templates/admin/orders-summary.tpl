<?php render('admin/orders-views', ['ordersView' => 'summary']); ?>
<?php $chartMax = max(1, ...array_values($summary['series'])); ?>
<form class="admin__actions admin__summary-tools" action="/admin/orders" method="get">
    <input type="hidden" name="view" value="summary">
    <?php if ($status !== 'all'): ?><input type="hidden" name="status" value="<?= escape($status) ?>"><?php endif; ?>
    <?php if ($number !== null): ?><input type="hidden" name="number" value="<?= escape($number) ?>"><?php endif; ?>
    <label for="summary-date">Дата сводки</label>
    <input id="summary-date" name="date" type="date" value="<?= escape($date) ?>" required>
    <button class="admin__button admin__button--quiet" type="submit">Показать</button>
</form>
<dl class="admin__summary-metrics">
    <div class="admin__panel"><dt>Новые заказы <small>Сейчас</small></dt><dd><?= escape($summary['active']['new']) ?></dd></div>
    <div class="admin__panel"><dt>В работе <small>Сейчас</small></dt><dd><?= escape(array_sum($summary['active']) - $summary['active']['new']) ?></dd></div>
    <div class="admin__panel"><dt>Доставлено <small><?= escape($dateLabel) ?></small></dt><dd><?= escape($summary['delivered']['count']) ?></dd></div>
    <div class="admin__panel"><dt>Сумма доставленных <small><?= escape($dateLabel) ?></small></dt><dd><?= escape(rubles($summary['delivered']['total'])) ?></dd></div>
</dl>
<div class="admin__summary-charts">
    <section class="admin__panel" aria-labelledby="summary-chart">
        <h2 id="summary-chart">Заказы за 7 дней</h2>
        <ol class="admin__summary-series">
            <?php foreach ($summary['series'] as $day => $count): ?>
                <li>
                    <span><?= escape($count) ?></span>
                    <meter min="0" max="<?= escape($chartMax) ?>" value="<?= escape($count) ?>"
                        aria-label="Заказы за <?= escape($day) ?>"><?= escape($count) ?></meter>
                    <span><?= escape($day) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>
    <section class="admin__panel" aria-labelledby="summary-active">
        <h2 id="summary-active">Активные заказы</h2>
        <dl class="admin__summary-stages">
            <?php foreach ($summary['active'] as $stage => $count): ?>
                <div><dt><?= escape($statuses[$stage]) ?></dt><dd><?= escape($count) ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </section>
</div>
<section class="admin__panel" aria-labelledby="summary-orders">
    <h2 id="summary-orders">Последние заказы</h2>
    <form class="admin__actions admin__summary-tools" action="/admin/orders" method="get">
        <input type="hidden" name="view" value="summary">
        <input type="hidden" name="date" value="<?= escape($date) ?>">
        <label for="summary-number">Номер заказа</label>
        <input id="summary-number" name="number" type="number" min="1" step="1" inputmode="numeric" value="<?= escape($number) ?>">
        <label for="summary-status">Статус</label>
        <select id="summary-status" name="status">
            <?php foreach ($statuses as $key => $label): ?>
                <option value="<?= escape($key) ?>"<?= $key === $status ? ' selected' : '' ?>><?= escape($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="admin__button admin__button--quiet" type="submit">Применить</button>
    </form>
    <?php if ($orders): ?>
        <ul class="admin__order-list">
            <?php foreach ($orders as $row): ?>
                <li class="admin__order-row">
                    <a href="/admin/orders/<?= escape($row['id']) ?>?from=summary&amp;date=<?= escape($date) ?><?= $status === 'all' ? '' : '&amp;status=' . escape($status) ?><?= $number === null ? '' : '&amp;number=' . escape($number) ?>">№<?= escape($row['id']) ?></a>
                    <span><?= escape($row['first_name'] . ' ' . $row['last_name']) ?></span>
                    <time datetime="<?= escape(gmdate(DATE_ATOM, (int) $row['created_at'])) ?>"><?= escape($row['display_time']) ?></time>
                    <strong><?= escape(rubles($row['subtotal'] + ($row['delivery_fee'] ?? 0))) ?></strong>
                    <span class="admin__order-status"><?= escape($statuses[$row['status']]) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="admin__empty">Заказы по этим условиям не найдены.</p>
    <?php endif; ?>
</section>
