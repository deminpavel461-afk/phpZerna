<nav class="admin__orders-views" aria-label="Вид заказов">
    <a href="/admin/orders"<?= !$boardView ? ' aria-current="page"' : '' ?>>Список</a>
    <a href="/admin/orders?view=board"<?= $boardView ? ' aria-current="page"' : '' ?>>Доска</a>
    <?php if ($boardView): ?><a href="/admin/orders?status=history">Завершённые</a><?php endif; ?>
</nav>
