<?php

declare(strict_types=1);

function migrationBackupUrl(string $route, string $group, string $name): string
{
    return '/admin/backups' . $route . '?' . http_build_query(['group' => $group, 'copy' => $name]);
}

function migrationBackupLink(string $name): ?string
{
    $group = str_starts_with($name, 'before-restore-') ? 'restores' : 'migrations';
    try {
        resolveDatabaseBackup($group, $name);
        return migrationBackupUrl('/download', $group, $name);
    } catch (InvalidArgumentException | DatabaseMigrationException) {
        return null;
    }
}

function showAdminDatabaseBackups(PDO $database, array $state): void
{
    $selected = null;
    $group = $_GET['group'] ?? null;
    $name = $_GET['copy'] ?? null;
    $canRestore = $state['target'] !== null;
    if ($canRestore && is_string($group) && is_string($name)) {
        try {
            $path = resolveDatabaseBackup($group, $name);
            $selected = ['group' => $group, 'name' => $name, 'date' => formatMigrationDate((int) filemtime($path))];
        } catch (InvalidArgumentException | DatabaseMigrationException) {
            $_SESSION['notice'] = 'Резервная копия не найдена.';
        }
    }

    $groups = [];
    foreach (['migrations' => 'Перед обновлением', 'restores' => 'Перед восстановлением', 'manual' => 'Другие копии'] as $key => $label) {
        $copies = listDatabaseBackups($key);
        foreach ($copies as &$copy) {
            $copy['date'] = formatMigrationDate($copy['modified']);
            $copy['download'] = migrationBackupUrl('/download', $key, $copy['name']);
            $copy['restore'] = $canRestore ? migrationBackupUrl('', $key, $copy['name']) : null;
        }
        unset($copy);
        $groups[$label] = $copies;
    }

    showAdmin($database, 'backups', 'Резервные копии', [
        'section' => 'backups', 'recovery' => !$state['ready'], 'backupGroups' => $groups, 'selected' => $selected,
    ]);
}

function downloadAdminDatabaseBackup(string $method): void
{
    $group = $_GET['group'] ?? null;
    $name = $_GET['copy'] ?? null;
    if (!is_string($group) || !is_string($name)) {
        http_response_code(404);
        return;
    }

    try {
        $path = resolveDatabaseBackup($group, $name);
    } catch (InvalidArgumentException | DatabaseMigrationException) {
        http_response_code(404);
        return;
    }
    header('Content-Type: application/vnd.sqlite3');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($path));
    if ($method !== 'HEAD') {
        readfile($path);
    }
}

function restoreAdminDatabaseBackup(): void
{
    if (postText('confirm') !== 'restore') {
        $_SESSION['notice'] = 'Подтвердите восстановление выбранной копии.';
    } else {
        try {
            restoreDatabaseBackup(postText('group'), postText('copy'), dirname(__DIR__), false);
            $_SESSION['notice'] = 'База восстановлена. Если пароль изменился, войдите повторно.';
        } catch (InvalidArgumentException | DatabaseMigrationException $error) {
            $_SESSION['notice'] = $error->getMessage();
        } catch (Throwable $error) {
            $_SESSION['notice'] = databaseMigrationError($error);
        }
    }
    header('Location: /admin/backups', true, 303);
}
