<?php

declare(strict_types=1);

function showMigrationJournal(PDO $database, array $state): void
{
    $attempts = [];
    $selected = null;
    $nextPage = null;
    $previousPage = null;
    if (migrationTableExists($database, 'schema_migration_attempts')) {
        $page = max(1, filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['max_range' => 1000000]]) ?: 1);
        $selected = is_string($_GET['attempt'] ?? null) && preg_match('/^[a-f0-9]{32}$/D', $_GET['attempt']) ? $_GET['attempt'] : null;
        $attempts = listMigrationAttempts($database, $page, $selected);
        if ($selected === null) {
            $nextPage = count($attempts) > 20 ? $page + 1 : null;
            $previousPage = $page > 1 ? $page - 1 : null;
            $attempts = array_slice($attempts, 0, 20);
        }
    }

    foreach ($attempts as &$attempt) {
        $attempt['steps'] = json_decode($attempt['steps'], true) ?: [];
        $attempt['date'] = formatMigrationDate((int) $attempt['started_at']);
        $attempt['download'] = $attempt['backup'] === null ? null : migrationBackupLink($attempt['backup']);
    }
    unset($attempt);

    showAdmin($database, 'migrations', 'Обновления базы', [
        'section' => 'migrations', 'recovery' => !$state['ready'], 'migrationState' => $state,
        'attempts' => $attempts, 'selectedAttempt' => $selected, 'nextPage' => $nextPage, 'previousPage' => $previousPage,
    ]);
}

function formatMigrationDate(int $timestamp): string
{
    return (new DateTimeImmutable('@' . $timestamp))->setTimezone(new DateTimeZone('Europe/Moscow'))->format('d.m.Y H:i:s');
}

function migrationBanner(PDO $database, string $returnPath): ?array
{
    $attempt = latestUnreadMigration($database);
    if ($attempt === null) {
        return null;
    }
    $steps = json_decode($attempt['steps'], true) ?: [];
    $attempt['label'] = $steps[$attempt['version_to']]['title'] ?? 'Актуальная схема';
    $attempt['url'] = migrationJournalPath($attempt['id']);
    $attempt['return_path'] = $returnPath;
    return $attempt;
}

function acknowledgeMigrationBanner(PDO $database): void
{
    $id = postText('attempt');
    if (preg_match('/^[a-f0-9]{32}$/D', $id)) {
        markMigrationAttemptRead($database, $id, time());
    }
    $returnPath = postText('return_path');
    redirect(preg_match('~^/admin(?:/[a-z0-9-]+)*$~D', $returnPath) ? $returnPath : '/admin/migrations');
}

function retryAdminDatabaseMigration(): void
{
    try {
        runDatabaseMigration(dirname(__DIR__), true, false);
        $_SESSION['notice'] = 'База обновлена.';
    } catch (Throwable $error) {
        $_SESSION['notice'] = databaseMigrationError($error);
    }

    header('Location: /admin/migrations', true, 303);
}
