<h2 id="order-cancel-title">Отменить заказ №<?= escape($order['id']) ?>?</h2>
<p id="order-cancel-description"><?= $order['status'] === 'courier'
    ? 'Уточните у курьера исход доставки перед отменой.' : 'После отмены заказ перейдёт в историю.' ?></p>
<form class="admin__form" method="post" action="<?= escape($orderUrl) ?>" data-admin-form>
    <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
    <input type="hidden" name="revision" value="<?= escape($order['revision']) ?>">
    <input type="hidden" name="action" value="status">
    <input type="hidden" name="status" value="cancelled">
    <div class="admin__field">
        <label for="cancel-reason">Причина отмены (необязательно)</label>
        <textarea name="cancel-reason" id="cancel-reason" rows="2" maxlength="500"<?= isset($errors['cancel-reason']) ? ' aria-invalid="true" aria-describedby="cancel-reason-error"' : '' ?>><?= escape($drafts['cancel-reason']) ?></textarea>
        <?php if (isset($errors['cancel-reason'])): ?><p class="admin__field-error" id="cancel-reason-error"><?= escape($errors['cancel-reason']) ?></p><?php endif; ?>
    </div>
    <div class="admin__actions">
        <?php if ($confirmCancel): ?>
            <a href="<?= escape($orderUrl) ?>">Вернуться к заказу</a>
        <?php else: ?>
            <button class="admin__button admin__button--quiet" type="button" data-close-order-cancel autofocus>Вернуться к заказу</button>
        <?php endif; ?>
        <button class="admin__button admin__button--danger" type="submit">Подтвердить отмену</button>
    </div>
</form>
