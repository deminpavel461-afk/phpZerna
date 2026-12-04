<nav class="admin__orders-views" aria-label="Вид заказов">
    <a href="/admin/orders?view=summary"<?= $ordersView === 'summary' ? ' aria-current="page"' : '' ?>>Сводка</a>
    <a href="/admin/orders"<?= $ordersView === 'list' ? ' aria-current="page"' : '' ?>>Список</a>
    <a href="/admin/orders?view=board"<?= $ordersView === 'board' ? ' aria-current="page"' : '' ?>>Доска</a>
    <?php if ($ordersView !== 'summary'): ?><a href="/admin/orders?status=history">Завершённые</a><?php endif; ?>
</nav>
