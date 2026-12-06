<div class="admin__actions">
    <a class="admin__button" href="/admin/reviews/new">Добавить отзыв</a>
</div>
<?php if ($reviews): ?>
    <ul class="admin__items">
        <?php foreach ($reviews as $review): ?>
            <li class="admin__item">
                <div class="admin__item-main"><div>
                    <a class="admin__item-name" href="/admin/reviews/<?= escape($review['id']) ?>"><?= escape($review['author']) ?></a>
                    <p class="admin__item-volumes">Оценка <?= escape($review['rating']) ?> из 5</p>
                </div></div>
                <div class="admin__item-actions">
                    <span class="admin__item-status admin__item-status--<?= $review['published'] ? 'available' : 'sold-out' ?>"><?= $review['published'] ? 'Опубликован' : 'Скрыт' ?></span>
                    <a class="admin__item-edit" href="/admin/reviews/<?= escape($review['id']) ?>" aria-label="Редактировать отзыв: <?= escape($review['author']) ?>">
                        <svg class="admin__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#pencil"></use></svg>
                        <svg class="admin__icon" width="14" height="14" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#chevron-right"></use></svg>
                    </a>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p class="admin__empty">Отзывов пока нет.</p>
<?php endif; ?>
