<?php

declare(strict_types=1);

require_once __DIR__ . '/migrations.php';

function storagePath(): string
{
    return rtrim(getenv('ZERNA_STORAGE_DIR') ?: dirname(__DIR__, 2) . '/storage', '/\\');
}

function openDatabase(bool $create = false): PDO
{
    $path = storagePath() . '/zerna.sqlite';
    if (!$create && !is_file($path)) {
        throw new RuntimeException('SQLite storage has not been initialized.');
    }
    $database = new PDO('sqlite:' . $path, options: [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $database->exec('PRAGMA foreign_keys = ON');
    $database->exec('PRAGMA busy_timeout = 5000');
    return $database;
}

function initializeDatabase(PDO $database): array
{
    return migrateDatabase($database, dirname(__DIR__));
}
