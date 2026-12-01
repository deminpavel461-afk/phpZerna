<?php

declare(strict_types=1);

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

function initializeDatabase(PDO $database): void
{
    $database->exec('BEGIN IMMEDIATE');
    try {
        $version = (int) $database->query('PRAGMA user_version')->fetchColumn();
        if ($version === 0) {
            $database->exec(file_get_contents(dirname(__DIR__) . '/schema.sql'));
            $database->exec(file_get_contents(dirname(__DIR__) . '/seed.sql'));
            $database->exec('PRAGMA user_version = 1');
        }
        if ($version < 2) {
            $database->exec("ALTER TABLE contacts ADD COLUMN landmark TEXT NOT NULL DEFAULT ''");
            $database->exec("UPDATE contacts SET landmark = 'Ориентир — Сиреневый бульвар'
                WHERE city = 'Санкт-Петербург' AND street = 'проспект Художников, 43/14'");
            $database->exec('PRAGMA user_version = 2');
        }
        if ($version < 3) {
            $database->exec("ALTER TABLE items ADD COLUMN subcategory TEXT NOT NULL DEFAULT ''");
            $database->exec('PRAGMA user_version = 3');
        }
        if ($version < 4) {
            require dirname(__DIR__) . '/migrations/menu-subcategories.php';
            $database->exec('PRAGMA user_version = 4');
        }
        if ($version < 5) {
            $database->exec("CREATE TABLE landing_copy (
                id INTEGER PRIMARY KEY CHECK (id = 1),
                revision INTEGER NOT NULL DEFAULT 0,
                overrides TEXT NOT NULL DEFAULT '{}'
            )");
            $database->exec('INSERT INTO landing_copy (id) VALUES (1)');
            $database->exec('PRAGMA user_version = 5');
        }
        if ($version < 6) {
            $database->exec(file_get_contents(dirname(__DIR__) . '/migrations/delivery-orders.sql'));
            $database->exec('PRAGMA user_version = 6');
        }
        if ($version < 7) {
            $database->exec('ALTER TABLE orders ADD COLUMN delivery_fee INTEGER CHECK (delivery_fee >= 0)');
            $database->exec('PRAGMA user_version = 7');
        }
        if ($version < 8) {
            $database->exec(file_get_contents(dirname(__DIR__) . '/migrations/mail.sql'));
            $database->exec('PRAGMA user_version = 8');
        }
        if ($version < 9) {
            $database->exec(file_get_contents(dirname(__DIR__) . '/migrations/mail-safety.sql'));
            $database->exec('PRAGMA user_version = 9');
        }
        $database->exec('COMMIT');
    } catch (Throwable $error) {
        $database->exec('ROLLBACK');
        throw $error;
    }
}
