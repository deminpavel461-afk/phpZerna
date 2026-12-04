<?php

declare(strict_types=1);

const MIGRATION_BACKUP_LIMIT = 5;
const DATABASE_BACKUP_MAX_AGE = 30 * 86400;

function databaseBackupDirectory(string $group, bool $create = false): ?string
{
    if (!in_array($group, ['migrations', 'restores', 'manual'], true)) {
        throw new InvalidArgumentException('Недопустимая категория копии.');
    }
    $path = realpath(storagePath());
    if ($path === false) {
        throw new DatabaseMigrationException('Хранилище базы недоступно.');
    }
    foreach ($group === 'manual' ? ['backups'] : ['backups', $group] as $segment) {
        $path .= DIRECTORY_SEPARATOR . $segment;
        if (!file_exists($path) && !is_link($path)) {
            if (!$create) {
                return null;
            }
            if (!@mkdir($path, 0700) && !is_dir($path)) {
                throw new DatabaseMigrationException('Не удалось создать каталог резервных копий.');
            }
        }
        if (!is_dir($path) || is_link($path) || realpath($path) !== $path) {
            throw new DatabaseMigrationException('Каталог резервных копий недоступен.');
        }
    }
    return $path;
}

function databaseBackupName(string $group, int $from, int $to, string $id, int $time): string
{
    $operation = $group === 'migrations' ? 'migrate' : 'restore';
    return "before-$operation-v$from-to-v$to-" . gmdate('Ymd-His', $time) . '-' . $id . '.sqlite';
}

function databaseBackupPattern(string $group): string
{
    return match ($group) {
        'migrations' => '/^before-migrate-v[0-9]+-to-v[0-9]+-[0-9]{8}-[0-9]{6}-[a-f0-9]{32}\.sqlite$/D',
        'restores' => '/^before-restore-v[0-9]+-to-v[0-9]+-[0-9]{8}-[0-9]{6}-[a-f0-9]{32}\.sqlite$/D',
        'manual' => '/^[a-zA-Z0-9][a-zA-Z0-9_-]{0,159}\.sqlite$/D',
        default => throw new InvalidArgumentException('Недопустимая категория копии.'),
    };
}

function resolveDatabaseBackup(string $group, string $name): string
{
    $pattern = databaseBackupPattern($group);
    $directory = databaseBackupDirectory($group);
    if ($directory === null || !preg_match($pattern, $name)) {
        throw new DatabaseMigrationException('Резервная копия не найдена.');
    }
    $path = $directory . DIRECTORY_SEPARATOR . $name;
    if (!is_file($path) || is_link($path) || realpath($path) !== $path) {
        throw new DatabaseMigrationException('Резервная копия не найдена.');
    }
    return $path;
}

function listDatabaseBackups(string $group): array
{
    $directory = databaseBackupDirectory($group);
    if ($directory === null) {
        return [];
    }
    $pattern = databaseBackupPattern($group);
    $copies = [];
    foreach (new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS) as $file) {
        if (!$file->isLink() && $file->isFile() && preg_match($pattern, $file->getFilename())) {
            $copies[] = ['name' => $file->getFilename(), 'modified' => $file->getMTime()];
        }
    }
    usort($copies, static fn (array $a, array $b): int => $b['modified'] <=> $a['modified'] ?: strcmp($b['name'], $a['name']));
    return $copies;
}

function checkDatabaseBackup(PDO $database): void
{
    if ($database->query('PRAGMA integrity_check')->fetchColumn() !== 'ok'
        || $database->query('PRAGMA foreign_key_check')->fetch() !== false) {
        throw new DatabaseMigrationException('Резервная копия не прошла проверку целостности.');
    }
}

function createDatabaseBackup(PDO $database, string $group, string $name): void
{
    $directory = databaseBackupDirectory($group, true);
    $destination = $directory . DIRECTORY_SEPARATOR . $name;
    $temporary = $destination . '.part';
    $mask = umask(0077);
    try {
        $database->exec('VACUUM main INTO ' . $database->quote($temporary));
        $copy = connectDatabaseFile($temporary);
        checkDatabaseBackup($copy);
        unset($copy);
        if (file_exists($destination) || !@rename($temporary, $destination)) {
            throw new DatabaseMigrationException('Не удалось сохранить резервную копию.');
        }
    } finally {
        unset($copy);
        umask($mask);
        if (is_file($temporary)) {
            @unlink($temporary);
        }
    }
}

function pruneDatabaseBackupGroup(string $group, int $now, bool $apply): int
{
    $directory = databaseBackupDirectory($group);
    if ($directory === null) {
        return 0;
    }

    $files = [];
    foreach (new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS) as $file) {
        if (!$file->isLink() && $file->isFile() && in_array($file->getExtension(), ['sqlite', 'part'], true)) {
            $files[$file->getFilename()] = $file->getMTime();
        }
    }
    uksort($files, static fn (string $a, string $b): int => $files[$b] <=> $files[$a]
        ?: strcmp(substr($b, -39, 32), substr($a, -39, 32)));

    $count = 0;
    $retained = 0;
    foreach ($files as $name => $modifiedAt) {
        $expired = $modifiedAt <= $now - DATABASE_BACKUP_MAX_AGE;
        if (!$expired && (!str_ends_with($name, '.sqlite') || $group !== 'migrations' || $retained++ < MIGRATION_BACKUP_LIMIT)) {
            continue;
        }
        $path = $directory . DIRECTORY_SEPARATOR . $name;
        if ($apply && !@unlink($path) && is_file($path)) {
            throw new DatabaseMigrationException('Не удалось удалить просроченную копию.');
        }
        $count++;
    }
    return $count;
}
