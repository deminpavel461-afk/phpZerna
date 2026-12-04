<?php

declare(strict_types=1);

final class DatabaseMigrationException extends RuntimeException {}

function loadDatabaseMigrations(string $directory): array
{
    $migrations = [];
    foreach (new DirectoryIterator($directory) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }
        $name = $file->getFilename();
        if (!$file->isFile() || $file->isLink() || !preg_match('/^([0-9]{3})-[a-z0-9]+(?:-[a-z0-9]+)*\.php$/D', $name, $matches)) {
            throw new RuntimeException("Некорректный файл миграции: $name.");
        }

        $version = (int) $matches[1];
        if ($version === 0 || isset($migrations[$version])) {
            throw new RuntimeException("Недопустимый или повторяющийся номер миграции: $name.");
        }
        $migration = require $file->getPathname();
        if (!is_array($migration)
            || !is_string($migration['title'] ?? null) || trim($migration['title']) === ''
            || !is_string($migration['description'] ?? null) || trim($migration['description']) === ''
            || !($migration['apply'] ?? null) instanceof Closure
            || !is_bool($migration['rebuild'] ?? false)) {
            throw new RuntimeException("Некорректное описание миграции: $name.");
        }
        $checksum = hash_file('sha256', $file->getPathname());
        if ($checksum === false) {
            throw new DatabaseMigrationException("Не удалось проверить файл миграции: $name.");
        }
        $migrations[$version] = $migration + ['file' => $name, 'checksum' => $checksum];
    }

    ksort($migrations);
    if ($migrations === [] || array_keys($migrations) !== range(1, count($migrations))) {
        throw new RuntimeException('Номера миграций должны начинаться с 001 и идти без пропусков.');
    }

    return $migrations;
}

function databaseMigrationFingerprint(array $migrations): string
{
    return hash('sha256', json_encode([array_column($migrations, 'file'), array_column($migrations, 'checksum')], JSON_THROW_ON_ERROR));
}

function getDatabaseVersion(PDO $database): int
{
    return (int) $database->query('PRAGMA user_version')->fetchColumn();
}

function quoteMigrationIdentifier(string $identifier): string
{
    return '"' . str_replace('"', '""', $identifier) . '"';
}

function migrationTableExists(PDO $database, string $table): bool
{
    $query = $database->prepare("SELECT 1 FROM sqlite_schema WHERE type = 'table' AND name = ?");
    $query->execute([$table]);
    return $query->fetchColumn() !== false;
}

function migrationColumnExists(PDO $database, string $table, string $column): bool
{
    $query = $database->prepare('SELECT 1 FROM pragma_table_xinfo(?) WHERE name = ?');
    $query->execute([$table, $column]);
    return $query->fetchColumn() !== false;
}

function addMigrationColumn(PDO $database, string $table, string $column, string $definition): void
{
    if (migrationTableExists($database, $table) && !migrationColumnExists($database, $table, $column)) {
        $database->exec('ALTER TABLE ' . quoteMigrationIdentifier($table)
            . ' ADD COLUMN ' . quoteMigrationIdentifier($column) . ' ' . $definition);
    }
}

function readMigrationSql(string $path): string
{
    $sql = file_get_contents($path);
    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException('Не удалось прочитать SQL: ' . basename($path));
    }
    return $sql;
}

function captureDatabaseSchema(PDO $database): array
{
    $objects = $database->query("SELECT type, name, sql FROM sqlite_schema
        WHERE name NOT GLOB 'sqlite_*' ORDER BY type, name")->fetchAll();
    $columns = $database->prepare('SELECT name, type, "notnull", dflt_value, pk, hidden
        FROM pragma_table_xinfo(?) ORDER BY cid');
    $foreignKeys = $database->prepare('SELECT * FROM pragma_foreign_key_list(?) ORDER BY id, seq');
    $schema = [];
    foreach ($objects as $object) {
        if ($object['type'] === 'table') {
            $columns->execute([$object['name']]);
            $object['columns'] = array_column($columns->fetchAll(), null, 'name');
            $foreignKeys->execute([$object['name']]);
            $object['foreign_keys'] = $foreignKeys->fetchAll();
        }
        $schema[$object['type']][$object['name']] = $object;
    }

    return $schema;
}

function compareDatabaseSchemas(array $before, array $after): array
{
    $changes = [];
    foreach (['table' => 'Таблица', 'index' => 'Индекс', 'view' => 'Представление', 'trigger' => 'Триггер'] as $type => $label) {
        $oldObjects = $before[$type] ?? [];
        $newObjects = $after[$type] ?? [];
        foreach (array_diff_key($newObjects, $oldObjects) as $name => $object) {
            $changes[] = "$label $name: добавлено";
        }
        foreach (array_diff_key($oldObjects, $newObjects) as $name => $object) {
            $changes[] = "$label $name: удалено";
        }
        foreach (array_intersect_key($newObjects, $oldObjects) as $name => $object) {
            $previous = $oldObjects[$name];
            if ($previous === $object) {
                continue;
            }
            if ($type !== 'table') {
                $changes[] = "$label $name: изменено";
                continue;
            }
            foreach (array_diff_key($object['columns'], $previous['columns']) as $column => $details) {
                $changes[] = "Добавлена колонка $name.$column";
            }
            foreach (array_diff_key($previous['columns'], $object['columns']) as $column => $details) {
                $changes[] = "Удалена колонка $name.$column";
            }
            foreach (array_intersect_key($object['columns'], $previous['columns']) as $column => $details) {
                if ($details !== $previous['columns'][$column]) {
                    $changes[] = "Изменена колонка $name.$column";
                }
            }
            if ($previous['foreign_keys'] !== $object['foreign_keys']) {
                $changes[] = "Изменены внешние ключи таблицы $name";
            }
            if ($previous['sql'] !== $object['sql']) {
                $changes[] = "Изменено определение таблицы $name";
            }
        }
    }

    return $changes;
}

function assertDatabaseMigrationVersion(PDO $database, int $version, int $targetVersion): void
{
    if ($version > $targetVersion) {
        throw new DatabaseMigrationException("Версия базы $version новее версии приложения $targetVersion.");
    }
    if ($version === 0 && $database->query("SELECT 1 FROM sqlite_schema WHERE name NOT GLOB 'sqlite_*'
        AND name NOT IN ('schema_migration_attempts', 'schema_migration_attempts_recent') LIMIT 1")->fetchColumn() !== false) {
        throw new DatabaseMigrationException('База содержит объекты, но у неё не указана версия схемы.');
    }
}

function migrateDatabase(
    PDO $database,
    string $appDirectory,
    ?array $migrations = null,
    ?Closure $onStep = null,
    ?Closure $onCommit = null,
): array {
    $migrations ??= loadDatabaseMigrations($appDirectory . '/migrations');
    $targetVersion = array_key_last($migrations);
    $version = getDatabaseVersion($database);
    assertDatabaseMigrationVersion($database, $version, $targetVersion);
    if ($version === $targetVersion) {
        return [];
    }

    $foreignKeysEnabled = (bool) $database->query('PRAGMA foreign_keys')->fetchColumn();
    $disableForeignKeys = false;
    foreach ($migrations as $number => $migration) {
        if ($number > $version && ($migration['rebuild'] ?? false)) {
            $disableForeignKeys = $foreignKeysEnabled;
            break;
        }
    }
    if ($disableForeignKeys) {
        $database->exec('PRAGMA foreign_keys = OFF');
    }

    try {
        $database->exec('BEGIN IMMEDIATE');
        try {
            $version = getDatabaseVersion($database);
            assertDatabaseMigrationVersion($database, $version, $targetVersion);

            $changes = [];
            if ($version < $targetVersion) {
                $schema = captureDatabaseSchema($database);
                if ($version > 0) {
                    foreach ($migrations as $number => $migration) {
                        if ($number <= $version) {
                            continue;
                        }
                        $onStep?->__invoke($number, null);
                        $migration['apply']($database);
                        $updatedSchema = captureDatabaseSchema($database);
                        $changes[$number] = compareDatabaseSchemas($schema, $updatedSchema);
                        $onStep?->__invoke($number, $changes[$number]);
                        $schema = $updatedSchema;
                    }
                }

                $onStep?->__invoke('schema', null);
                $database->exec(readMigrationSql($appDirectory . '/schema.sql'));
                if ($version === 0) {
                    $database->exec(readMigrationSql($appDirectory . '/seed.sql'));
                }
                $changes['schema'] = compareDatabaseSchemas($schema, captureDatabaseSchema($database));
                $onStep?->__invoke('schema', $changes['schema']);
                if ($database->query('PRAGMA foreign_key_check')->fetch() !== false) {
                    throw new DatabaseMigrationException('После миграции найдены нарушенные внешние ключи.');
                }
                $database->exec('PRAGMA user_version = ' . $targetVersion);
                $onCommit?->__invoke();
            }

            $database->exec('COMMIT');
            return $changes;
        } catch (Throwable $error) {
            $database->exec('ROLLBACK');
            throw $error;
        }
    } finally {
        if ($disableForeignKeys) {
            $database->exec('PRAGMA foreign_keys = ON');
        }
    }
}
