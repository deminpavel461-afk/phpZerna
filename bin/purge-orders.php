<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

try {
    require dirname(__DIR__) . '/app/core/release.php';
    verifyApplicationRelease(dirname(__DIR__));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}

require dirname(__DIR__) . '/app/core/database.php';
require dirname(__DIR__) . '/app/services/database-migrations.php';

if (array_diff(array_slice($argv, 1), ['--apply', '--backups'])) {
    fwrite(STDERR, "Usage: php bin/purge-orders.php [--apply] [--backups]\n");
    exit(1);
}

function pruneExpiredBackups(string $storage, int $now, bool $apply): int
{
    $root = realpath($storage);
    if ($root === false) {
        throw new RuntimeException('Storage directory not found.');
    }
    $directory = $root . DIRECTORY_SEPARATOR . 'backups';
    if (is_link($directory)) {
        throw new RuntimeException('Backup directory cannot be a symbolic link.');
    }
    if (!file_exists($directory)) {
        return 0;
    }
    if (!is_dir($directory) || realpath($directory) !== $directory) {
        throw new RuntimeException('Unexpected backup directory.');
    }

    $cutoff = $now - ORDER_RETENTION_DAYS * 86400;
    $count = 0;
    foreach (new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS) as $file) {
        if ($file->isLink() || !$file->isFile() || $file->getExtension() !== 'sqlite' || $file->getMTime() > $cutoff) {
            continue;
        }
        $path = $file->getPathname();
        if ($apply && !@unlink($path) && (file_exists($path) || is_link($path))) {
            throw new RuntimeException('Unable to remove an expired backup.');
        }
        $count++;
    }
    return $count;
}

$apply = in_array('--apply', $argv, true);
$backups = in_array('--backups', $argv, true);
$now = time();
$failed = false;
try {
    $count = withDatabaseMigrationLock(static function () use ($now, $apply): int {
        $database = openCompatibleDatabase();
        return $database === null ? 0 : pruneExpiredOrders($database, $now, $apply);
    }, LOCK_SH);
    echo $apply ? "Deleted orders: {$count}.\n" : "Orders eligible for deletion: {$count}. No records changed.\n";
} catch (Throwable) {
    fwrite(STDERR, "Could not process order retention.\n");
    $failed = true;
}

if ($backups) {
    try {
        $count = withDatabaseMigrationLock(static function () use ($now, $apply): int {
            return pruneExpiredBackups(storagePath(), $now, $apply)
                + pruneDatabaseBackupGroup('migrations', $now, $apply)
                + pruneDatabaseBackupGroup('restores', $now, $apply);
        });
        echo $apply ? "Deleted backups: {$count}.\n" : "Backups eligible for deletion: {$count}. No files changed.\n";
    } catch (Throwable) {
        fwrite(STDERR, "Could not process backup retention.\n");
        $failed = true;
    }
}

exit($failed ? 1 : 0);
