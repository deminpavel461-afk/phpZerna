<?php

declare(strict_types=1);

function databaseMigrationState(string $appDirectory): array
{
    $state = ['version' => null, 'target' => null, 'ready' => false, 'attempt' => false, 'message' => ''];
    try {
        $database = is_file(storagePath() . '/zerna.sqlite') ? openDatabase() : null;
        $version = $database === null ? 0 : getDatabaseVersion($database);
        $state['version'] = $version;
        $migrations = loadDatabaseMigrations($appDirectory . '/migrations');
        $state['target'] = array_key_last($migrations);
        if ($database !== null) {
            assertDatabaseMigrationVersion($database, $version, $state['target']);
            $journal = migrationTableExists($database, 'schema_migration_attempts');
            $state['ready'] = $version === $state['target'] && $journal;
            if ($state['ready']) {
                return $state;
            }
            $fingerprint = databaseMigrationFingerprint($migrations);
            if (hasMigrationFailureMarker($version, $fingerprint)
                || ($journal && migrationAttemptFailed($database, $version, $fingerprint))) {
                $state['message'] = 'Предыдущая попытка обновления завершилась ошибкой.';
                return $state;
            }
        }
        $state['attempt'] = true;
        $state['message'] = 'Обновление базы ещё не выполнено.';
    } catch (Throwable $error) {
        $state['message'] = databaseMigrationError($error);
    }
    return $state;
}

function isDatabaseRecoveryAction(string $path, string $method): bool
{
    return $method === 'POST' && in_array($path, ['/admin/migrations/retry', '/admin/backups/restore'], true);
}

function runApplicationRequest(string $path, string $method, string $appDirectory, Closure $route): void
{
    prepareDatabaseStorage();
    $exclusive = isDatabaseRecoveryAction($path, $method);
    $lockMode = $exclusive ? LOCK_EX : LOCK_SH;
    $target = null;

    $dispatch = static function (bool $allowUpdate) use ($path, $method, $appDirectory, $route, $exclusive, &$target): bool {
        $state = databaseMigrationState($appDirectory);
        $target = $state['target'];
        if ($allowUpdate && !$exclusive && $state['attempt']) {
            return false;
        }
        if (!$state['ready'] && $path !== '/admin' && !str_starts_with($path, '/admin/')) {
            showDatabaseMaintenance($method);
            return true;
        }
        if (!$state['ready'] && ($state['version'] === null || !is_file(storagePath() . '/zerna.sqlite'))) {
            showDatabaseMaintenance($method);
            return true;
        }
        $route($state);
        return true;
    };

    if (!withDatabaseMigrationLock(static fn () => $dispatch(true), $lockMode)) {
        try {
            runDatabaseMigration($appDirectory);
        } catch (Throwable $error) {
            error_log('Web database update: ' . databaseMigrationError($error));
        }
        withDatabaseMigrationLock(static fn () => $dispatch(false), $lockMode);
    }

    if ($exclusive && $target !== null) {
        dispatchMigrationNotices($target);
    }
}

function showDatabaseMaintenance(string $method): void
{
    http_response_code(503);
    header('Cache-Control: no-store');
    header('Retry-After: 60');
    header('Content-Type: text/html; charset=UTF-8');

    if ($method !== 'HEAD') {
        render('maintenance');
    }
}
