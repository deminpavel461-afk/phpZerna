<?php

declare(strict_types=1);

const ZERNA_PACKAGED_RELEASE = false;

final class ApplicationReleaseException extends RuntimeException {}

function verifyApplicationRelease(string $directory, bool $ignoreMaintenance = false): ?int
{
    $root = realpath($directory);
    if ($root === false) {
        throw new ApplicationReleaseException('Каталог релиза недоступен.');
    }
    if (!$ignoreMaintenance && file_exists($root . '/.deploying')) {
        throw new ApplicationReleaseException('Включён режим обслуживания.');
    }

    $manifestPath = $root . '/app/release.json';
    if (!file_exists($manifestPath) && !is_link($manifestPath) && !ZERNA_PACKAGED_RELEASE) {
        return null;
    }

    $json = !is_link($manifestPath) ? @file_get_contents($manifestPath, false, null, 0, 262145) : false;
    $manifest = is_string($json) && strlen($json) <= 262144 ? json_decode($json, true, 16) : null;
    if (!is_array($manifest) || ($manifest['format'] ?? null) !== 1
        || !is_int($manifest['schema_version'] ?? null) || !is_array($manifest['files'] ?? null)) {
        throw new ApplicationReleaseException('Манифест PHP-релиза отсутствует или повреждён.');
    }

    $files = $manifest['files'];
    foreach (['.htaccess', 'index.php', 'maintenance.html', 'app/core/release.php', 'app/schema.sql', 'app/seed.sql',
        'bin/setup.php', 'bin/verify-release.php', 'bin/purge-orders.php', 'bin/send-mail.php', 'manifest.webmanifest',
        'app/site-url.txt', 'robots.txt', 'sitemap.xml'] as $required) {
        if (!isset($files[$required])) {
            throw new ApplicationReleaseException('Не заполнен список обязательных файлов релиза.');
        }
    }

    $migrations = [];
    foreach ($files as $name => $expected) {
        if (!is_string($name) || ($name !== '.htaccess' && !preg_match('~^[a-z0-9][a-z0-9_.-]*(?:/[a-z0-9][a-z0-9_.-]*)*$~iD', $name))
            || !is_string($expected) || !preg_match('/^[a-f0-9]{64}$/D', $expected)) {
            throw new ApplicationReleaseException('Некорректная запись в манифесте PHP-релиза.');
        }

        $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $name);
        if (!is_file($path) || is_link($path) || realpath($path) !== $path || @hash_file('sha256', $path) !== $expected) {
            throw new ApplicationReleaseException('Файл релиза отсутствует или отличается от сборки: ' . $name);
        }

        if (str_starts_with($name, 'app/migrations/')) {
            if (!preg_match('~^app/migrations/([0-9]{3})-[a-z0-9]+(?:-[a-z0-9]+)*\.php$~D', $name, $matches)) {
                throw new ApplicationReleaseException('В комплекте найден файл миграции с некорректным именем.');
            }
            $migrations[] = (int) $matches[1];
        }
    }

    $actualMigrations = new DirectoryIterator($root . '/app/migrations');
    foreach ($actualMigrations as $file) {
        if (!$file->isDot() && !isset($files['app/migrations/' . $file->getFilename()])) {
            throw new ApplicationReleaseException('В каталоге миграций есть файл из другого релиза.');
        }
    }
    sort($migrations, SORT_NUMERIC);
    $version = $manifest['schema_version'];
    if ($version < 1 || $version > 999 || $migrations !== range(1, $version)) {
        throw new ApplicationReleaseException('Версии миграций в комплекте PHP-релиза не совпадают с манифестом.');
    }

    return $version;
}
