<?php

declare(strict_types=1);

require_once __DIR__ . '/migrations.php';

function storagePath(): string
{
    return rtrim(getenv('ZERNA_STORAGE_DIR') ?: dirname(__DIR__, 2) . '/storage', '/\\');
}

function prepareDatabaseStorage(): void
{
    $directory = storagePath();
    foreach ([$directory, $directory . '/media'] as $path) {
        if (!is_dir($path) && !@mkdir($path, 0700, true) && !is_dir($path)) {
            throw new DatabaseMigrationException('Не удалось подготовить хранилище базы.');
        }
    }
}

function openDatabase(bool $create = false): PDO
{
    $path = storagePath() . '/zerna.sqlite';
    if (!$create && !is_file($path)) {
        throw new RuntimeException('SQLite storage has not been initialized.');
    }
    if (!$create || is_file($path)) {
        return connectDatabaseFile($path);
    }
    $mask = umask(0077);
    try {
        return connectDatabaseFile($path);
    } finally {
        umask($mask);
    }
}

function connectDatabaseFile(string $path): PDO
{
    $database = new PDO('sqlite:' . $path, options: [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $database->exec('PRAGMA foreign_keys = ON');
    $database->exec('PRAGMA busy_timeout = 5000');
    return $database;
}
