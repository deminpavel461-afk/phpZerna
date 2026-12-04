Версия базы: <?= $attempt['version_from'] ?> → <?= $attempt['version_to'] . "\n" ?>
Результат: <?= ($attempt['status'] === 'success' ? 'Обновление завершено.' : ($attempt['error'] ?? 'Ошибка обновления.')) . "\n" ?>
<?php foreach ($steps as $step): ?>
<?= $step['title'] . "\n" ?>
<?php if ($attempt['status'] === 'success'): ?>
<?php foreach ($step['changes'] as $change): ?>
<?= '- ' . $change . "\n" ?>
<?php endforeach ?>
<?php endif ?>
<?php endforeach ?>
Автокопия: <?= ($attempt['backup'] ?? 'Новая база, копия не требовалась.') . "\n" ?>
Журнал: <?= $journalUrl . "\n" ?>
