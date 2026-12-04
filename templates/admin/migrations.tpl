<section class="admin__panel" aria-labelledby="migration-state-title">
    <h2 id="migration-state-title">Версии схемы</h2>
    <dl class="admin__migration-meta">
        <div><dt>База</dt><dd><?= escape($migrationState['version'] ?? 'Недоступна') ?></dd></div>
        <div><dt>Приложение</dt><dd><?= escape($migrationState['target'] ?? 'Недоступна') ?></dd></div>
    </dl>
    <?php if (!$migrationState['ready']): ?>
        <p role="status"><?= escape($migrationState['message']) ?></p>
        <?php if ($migrationState['target'] !== null && $migrationState['version'] !== null && $migrationState['version'] <= $migrationState['target']): ?>
            <form action="/admin/migrations/retry" method="post">
                <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
                <button class="admin__button" type="submit">Повторить обновление</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section class="admin__migration-history" aria-labelledby="migration-history-title">
    <h2 id="migration-history-title">Журнал попыток</h2>
    <?php if ($attempts === []): ?>
        <p>Записей пока нет.</p>
    <?php endif; ?>
    <?php foreach ($attempts as $attempt): ?>
        <article class="admin__panel admin__migration-record" id="attempt-<?= escape($attempt['id']) ?>">
            <h3><?= $attempt['operation'] === 'restore' ? 'Восстановление' : 'Обновление' ?>
                <?= escape((int) $attempt['version_from']) ?> → <?= escape((int) $attempt['version_to']) ?></h3>
            <dl class="admin__migration-meta">
                <div><dt>Начало, МСК</dt><dd><?= escape($attempt['date']) ?></dd></div>
                <div><dt>Длительность</dt><dd><?= $attempt['duration_ms'] === null ? 'Ожидается' : escape($attempt['duration_ms'] . ' мс') ?></dd></div>
                <div><dt>Результат</dt><dd><?= escape(['success' => 'Успех', 'running' => 'Выполняется', 'failed' => 'Ошибка'][$attempt['status']] ?? 'Неизвестно') ?></dd></div>
                <div><dt>Прочитано</dt><dd><?= $attempt['read_at'] === null ? 'Нет' : 'Да' ?></dd></div>
                <div><dt>Письмо</dt><dd><?= escape(['pending' => 'Ожидает', 'sending' => 'Отправляется', 'sent' => 'Отправлено', 'failed' => 'Ошибка отправки', 'skipped' => 'Пропущено'][$attempt['mail_status']] ?? 'Неизвестно') ?></dd></div>
            </dl>
            <?php if ($attempt['error'] !== null): ?>
                <p><?= escape($attempt['error']) ?></p>
            <?php endif; ?>
            <?php if ($attempt['mail_error'] !== null): ?>
                <p><?= escape($attempt['mail_error']) ?></p>
            <?php endif; ?>
            <?php if ($attempt['backup'] !== null): ?>
                <p>Резервная копия
                    <?php if ($attempt['download'] !== null): ?>
                        <a href="<?= escape($attempt['download']) ?>"><?= escape($attempt['backup']) ?></a>
                    <?php else: ?>
                        <?= escape($attempt['backup']) ?> (файл недоступен)
                    <?php endif; ?>
                </p>
            <?php elseif ((int) $attempt['version_from'] > 0 && $attempt['status'] === 'failed'): ?>
                <p>Резервная копия не создана.</p>
            <?php endif; ?>
            <details>
                <summary>Шаги и изменения</summary>
                <ol>
                    <?php foreach ($attempt['steps'] as $number => $step): ?>
                        <li>
                            <strong><?= is_int($number) ? escape($number . '. ') : '' ?><?= escape($step['title']) ?></strong>
                            <p><?= escape($step['description']) ?></p>
                            <p><?= escape(['success' => 'Выполнен', 'running' => 'Начат', 'failed' => 'Ошибка', 'rolled_back' => 'Изменения отменены', 'pending' => 'Не выполнен'][$step['status']] ?? '') ?>
                                <?= $step['duration_ms'] === null ? '' : escape('· ' . $step['duration_ms'] . ' мс') ?></p>
                            <?php if ($step['changes']): ?>
                                <ul>
                                    <?php foreach ($step['changes'] as $change): ?>
                                        <li><?= escape($change) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </details>
        </article>
    <?php endforeach; ?>
    <?php if ($previousPage !== null || $nextPage !== null || $selectedAttempt !== null): ?>
    <nav class="admin__actions" aria-label="Страницы журнала">
        <?php if ($previousPage !== null): ?><a href="?page=<?= escape($previousPage) ?>">Предыдущая страница</a><?php endif; ?>
        <?php if ($nextPage !== null): ?><a href="?page=<?= escape($nextPage) ?>">Следующая страница</a><?php endif; ?>
        <?php if ($selectedAttempt !== null): ?><a href="/admin/migrations">Весь журнал</a><?php endif; ?>
    </nav>
    <?php endif; ?>
</section>
