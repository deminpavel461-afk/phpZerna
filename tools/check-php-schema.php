<?php

declare(strict_types=1);

function comparableReleaseSchema(PDO $database): array
{
    $schema = captureDatabaseSchema($database);
    $sqlTokens = <<<'REGEX'
~'(?:[^']|'')*'|"(?:[^"]|"")*"|--[^\r\n]*|/\*[\s\S]*?\*/|[\pL_][\pL\pN_]*|[^\s]~u
REGEX;
    foreach ($schema as &$objects) {
        foreach ($objects as &$object) {
            preg_match_all($sqlTokens, $object['sql'] ?? '', $matches);
            $tokens = [];
            foreach ($matches[0] as $token) {
                if (str_starts_with($token, '--') || str_starts_with($token, '/*')) {
                    continue;
                }
                if (preg_match('/^"([a-z_][a-z0-9_]*)"$/iD', $token, $name)) {
                    $token = $name[1];
                }
                $tokens[] = str_starts_with($token, "'") ? $token : strtolower($token);
            }
            $object['sql'] = $tokens;
        }
        unset($object);
    }
    unset($objects);

    return $schema;
}

try {
    if (PHP_SAPI !== 'cli' || !extension_loaded('pdo_sqlite') || !extension_loaded('mbstring')) {
        throw new RuntimeException('Нужен PHP CLI с расширениями pdo_sqlite и mbstring.');
    }
    $root = realpath($argv[1] ?? '');
    if ($root === false) {
        throw new RuntimeException('Укажите путь к собираемому PHP-релизу.');
    }
    require $root . '/app/core/release.php';
    $version = verifyApplicationRelease($root, true);
    require $root . '/app/core/database.php';

    $manifest = json_decode(file_get_contents($root . '/app/release.json'), true, 16, JSON_THROW_ON_ERROR);
    foreach (array_keys($manifest['files']) as $name) {
        if (preg_match('/\.(?:php|tpl)$/D', $name)) {
            try {
                token_get_all(file_get_contents($root . '/' . $name), TOKEN_PARSE);
            } catch (ParseError $error) {
                throw new RuntimeException('Ошибка PHP в ' . $name . ', строка ' . $error->getLine() . '.');
            }
        }
    }

    $app = $root . '/app';
    $migrations = loadDatabaseMigrations($app . '/migrations');
    if (array_key_last($migrations) !== $version) {
        throw new RuntimeException('Версия по метаданным миграций отличается от версии комплекта.');
    }

    $fresh = connectDatabaseFile(':memory:');
    migrateDatabase($fresh, $app, $migrations);
    $upgraded = connectDatabaseFile(':memory:');
    $migrations[1]['apply']($upgraded);
    $upgraded->exec('PRAGMA user_version = 1');
    migrateDatabase($upgraded, $app, $migrations);

    $freshSchema = comparableReleaseSchema($fresh);
    $upgradedSchema = comparableReleaseSchema($upgraded);
    if ($freshSchema !== $upgradedSchema) {
        $differences = compareDatabaseSchemas($upgradedSchema, $freshSchema);
        throw new RuntimeException('Схема новой базы отличается от результата миграций из версии 1.'
            . ($differences ? PHP_EOL . implode(PHP_EOL, $differences) : ''));
    }

    fwrite(STDOUT, "Манифест, синтаксис и совпадение схем SQLite для версии $version проверены." . PHP_EOL);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
