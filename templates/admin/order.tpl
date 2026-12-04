<div class="admin__actions">
    <?php if (empty($embedded)): ?>
        <a href="<?= escape($returnUrl) ?>"><?= escape($returnLabel) ?></a>
    <?php endif; ?>
    <strong class="admin__order-status"><?= escape($statuses[$order['status']]) ?></strong>
    <time datetime="<?= escape(gmdate(DATE_ATOM, (int) $order['created_at'])) ?>"><?= escape($order['display_time']) ?></time>
</div>
<?php if ($feedback !== ''): ?><p class="admin__errors" role="alert"><?= escape($feedback) ?></p><?php endif; ?>
<?php if ($nextStatus): ?>
    <div class="admin__actions admin__order-actions">
        <form method="post" action="<?= escape($orderUrl) ?>" data-admin-form>
            <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
            <input type="hidden" name="revision" value="<?= escape($order['revision']) ?>">
            <input type="hidden" name="action" value="status">
            <input type="hidden" name="status" value="<?= escape($nextStatus) ?>">
            <button class="admin__button" type="submit">Статус «<?= escape($statuses[$nextStatus]) ?>»</button>
        </form>
        <?php if (!$confirmCancel): ?>
            <a class="admin__button admin__button--quiet" href="<?= escape($cancelUrl) ?>" data-open-order-cancel>Отменить заказ</a>
        <?php endif; ?>
    </div>
    <?php if ($confirmCancel): ?>
        <section class="admin__order-panel" aria-labelledby="order-cancel-title">
            <?php render('admin/order-cancel', compact('order', 'orderUrl', 'csrf', 'errors', 'drafts', 'confirmCancel')); ?>
        </section>
    <?php else: ?>
        <dialog class="admin__dialog" data-order-cancel-dialog aria-labelledby="order-cancel-title" aria-describedby="order-cancel-description">
            <?php render('admin/order-cancel', compact('order', 'orderUrl', 'csrf', 'errors', 'drafts', 'confirmCancel')); ?>
        </dialog>
    <?php endif; ?>
<?php endif; ?>

<div class="admin__order-details">
    <section class="admin__order-panel" aria-labelledby="order-client-title">
        <?php if (empty($embedded)): ?><h2 id="order-client-title">Клиент и доставка</h2>
        <?php else: ?><h3 id="order-client-title">Клиент и доставка</h3><?php endif; ?>
        <dl class="admin__order-contact">
            <dt>Клиент</dt>
            <dd><?= escape($order['first_name'] . ' ' . $order['last_name']) ?></dd>
            <dt>Телефон</dt>
            <dd><a href="tel:<?= escape($order['phone']) ?>"><?= escape($order['phone']) ?></a></dd>
            <dt>Электронная почта</dt>
            <dd><a href="mailto:<?= escape($order['email_href']) ?>"><?= escape($order['email']) ?></a></dd>
            <dt>Адрес</dt>
            <dd><?= escape($order['address']) ?></dd>
            <?php if ($order['comment'] !== ''): ?>
                <dt>Комментарий клиента</dt>
                <dd class="admin__order-message"><?= escape($order['comment']) ?></dd>
            <?php endif; ?>
        </dl>
    </section>
    <section class="admin__order-panel" aria-labelledby="order-items-title">
        <?php if (empty($embedded)): ?><h2 id="order-items-title">Состав заказа</h2>
        <?php else: ?><h3 id="order-items-title">Состав заказа</h3><?php endif; ?>
        <ul class="admin__order-list">
            <?php foreach ($order['items'] as $item): ?>
                <li class="admin__order-line">
                    <span>
                        <strong><?= escape($item['name']) ?></strong>
                        <?php if ($item['volume'] !== null): ?><span><?= escape($item['volume']) ?> мл</span><?php endif; ?>
                    </span>
                    <span><?= escape($item['quantity']) ?> шт. × <?= escape(rubles($item['unit_price'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="admin__order-line"><strong>Сумма позиций</strong> <strong><?= escape(rubles($order['subtotal'])) ?></strong></p>
        <?php if ($order['delivery_fee'] !== null): ?>
            <p class="admin__order-line"><span>Доставка</span> <span><?= escape(rubles($order['delivery_fee'])) ?></span></p>
            <p class="admin__order-line"><strong>Итого</strong> <strong><?= escape(rubles($order['subtotal'] + $order['delivery_fee'])) ?></strong></p>
        <?php else: ?>
            <p>Тариф доставки по этому заказу не зафиксирован.</p>
        <?php endif; ?>
    </section>
</div>

<section class="admin__order-panel" aria-labelledby="order-history-title">
    <?php if (empty($embedded)): ?><h2 id="order-history-title">История заказа</h2>
    <?php else: ?><h3 id="order-history-title">История заказа</h3><?php endif; ?>
    <ol class="admin__order-list">
        <?php foreach ($order['events'] as $event): ?>
            <li class="admin__order-event">
                <time datetime="<?= escape(gmdate(DATE_ATOM, (int) $event['created_at'])) ?>"><?= escape($event['display_time']) ?></time>
                <strong><?= escape($statuses[$event['status']] ?? 'Заметка') ?></strong>
                <?php if ($event['message'] !== ''): ?>
                    <p class="admin__order-message"><?= escape($event['message']) ?></p>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
    <form class="admin__form" method="post" action="<?= escape($orderUrl) ?>" data-admin-form>
        <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
        <input type="hidden" name="revision" value="<?= escape($order['revision']) ?>">
        <input type="hidden" name="action" value="note">
        <div class="admin__field">
            <label for="order-note">Внутренняя заметка</label>
            <textarea name="order-note" id="order-note" rows="3" maxlength="500" required<?= isset($errors['order-note']) ? ' aria-invalid="true" aria-describedby="order-note-error"' : '' ?>><?= escape($drafts['order-note']) ?></textarea>
            <?php if (isset($errors['order-note'])): ?><p class="admin__field-error" id="order-note-error"><?= escape($errors['order-note']) ?></p><?php endif; ?>
        </div>
        <button class="admin__button" type="submit">Сохранить заметку</button>
    </form>
</section>
