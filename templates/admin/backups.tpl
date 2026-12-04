<?php if ($selected !== null): ?>
    <section class="admin__panel" aria-labelledby="restore-database-title">
        <h2 id="restore-database-title">Восстановить выбранную копию?</h2>
        <p><?= escape($selected['name']) ?> · <?= escape($selected['date']) ?> МСК</p>
        <p>Заказы, настройки и другие изменения в базе после даты копии будут потеряны.
            Перед заменой текущая база будет сохранена в отдельную резервную копию.</p>
        <form class="admin__actions" action="/admin/backups/restore" method="post" aria-labelledby="restore-database-title">
            <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
            <input type="hidden" name="group" value="<?= escape($selected['group']) ?>">
            <input type="hidden" name="copy" value="<?= escape($selected['name']) ?>">
            <button class="admin__button admin__button--danger" type="submit" name="confirm" value="restore">Восстановить базу</button>
            <a href="/admin/backups">Отмена</a>
        </form>
    </section>
<?php endif; ?>

<div class="admin__migration-history">
    <?php foreach ($backupGroups as $label => $copies): ?>
        <section class="admin__panel" aria-label="<?= escape($label) ?>">
            <h2><?= escape($label) ?></h2>
            <?php if ($copies === []): ?>
                <p>Копий пока нет.</p>
            <?php else: ?>
                <ul class="admin__backup-list">
                    <?php foreach ($copies as $copy): ?>
                        <li>
                            <p><?= escape($copy['name']) ?> · <?= escape($copy['date']) ?> МСК</p>
                            <div class="admin__actions">
                                <a href="<?= escape($copy['download']) ?>" aria-label="Скачать копию <?= escape($copy['name']) ?>">Скачать</a>
                                <?php if ($copy['restore'] !== null): ?>
                                    <a href="<?= escape($copy['restore']) ?>" aria-label="Восстановить копию <?= escape($copy['name']) ?>">Восстановить</a>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
