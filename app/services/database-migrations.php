<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/migrations.php';
require_once __DIR__ . '/database-backups.php';
require_once __DIR__ . '/migration-mail.php';
require_once __DIR__ . '/../models/orders.php';

function withDatabaseMigrationLock(Closure $operation, int $mode = LOCK_EX): mixed
{
    static $heldMode = null;
    if ($heldMode !== null) {
        if ($heldMode === LOCK_SH && $mode === LOCK_EX) {
            throw new LogicException('A shared database lock cannot be upgraded.');
        }
        return $operation();
    }

    $path = storagePath() . '/migration.lock';
    $mask = umask(0077);
    try {
        $lock = is_link($path) ? false : @fopen($path, 'c+b');
    } finally {
        umask($mask);
    }
    if ($lock === false) {
        throw new DatabaseMigrationException('Не удалось открыть блокировку обновления базы.');
    }
    try {
        $deadline = hrtime(true) + 5_000_000_000;
        do {
            if (flock($lock, $mode | LOCK_NB)) {
                $heldMode = $mode;
                return $operation();
            }
            usleep(50000);
        } while (hrtime(true) < $deadline);
        throw new DatabaseMigrationException('База занята другим обновлением. Повторите позже.');
    } finally {
        $heldMode = null;
        fclose($lock);
    }
}

function openCompatibleDatabase(): ?PDO
{
    if (!is_file(storagePath() . '/zerna.sqlite')) {
        return null;
    }
    $database = openDatabase();
    $migrations = loadDatabaseMigrations(dirname(__DIR__) . '/migrations');
    return getDatabaseVersion($database) === array_key_last($migrations) ? $database : null;
}

function newMigrationAttempt(int $version, array $migrations, ?string $backupGroup): array
{
    $target = array_key_last($migrations);
    $started = time();
    $id = sprintf('%016x', (int) (microtime(true) * 1_000_000)) . bin2hex(random_bytes(8));
    $steps = [];
    foreach ($migrations as $number => $migration) {
        if ($version > 0 && $number > $version) {
            $steps[$number] = [
                'title' => $migration['title'], 'description' => $migration['description'],
                'status' => 'pending', 'changes' => [], 'duration_ms' => null,
            ];
        }
    }
    $steps['schema'] = [
        'title' => 'Актуальная схема', 'description' => 'Создаёт недостающие таблицы и индексы.',
        'status' => 'pending', 'changes' => [], 'duration_ms' => null,
    ];

    return [
        'id' => $id, 'version_from' => $version, 'version_to' => $target, 'started_at' => $started,
        'fingerprint' => databaseMigrationFingerprint($migrations), 'steps' => $steps,
        'operation' => $backupGroup === 'restores' ? 'restore' : 'migration',
        'backup' => $backupGroup === null ? null : databaseBackupName($backupGroup, $version, $target, $id, $started),
    ];
}

function databaseMigrationError(Throwable $error): string
{
    if ($error instanceof DatabaseMigrationException) {
        return $error->getMessage();
    }
    if ($error instanceof PDOException) {
        $sqliteCode = (int) ($error->errorInfo[1] ?? 0);
        return match ($sqliteCode & 255) {
            5, 6 => 'SQLite занята другой операцией.',
            8 => 'SQLite открыта только для чтения.',
            10 => 'Ошибка ввода-вывода SQLite.',
            11, 26 => 'Файл базы повреждён или имеет неподдерживаемый формат.',
            13 => 'В хранилище SQLite закончилось место.',
            19 => 'SQLite отклонила изменение из-за ограничения целостности.',
            default => 'Ошибка SQLite при изменении схемы (код ' . $sqliteCode . ').',
        };
    }
    return 'При обновлении базы произошла внутренняя ошибка (' . get_class($error) . ').';
}

function writeMigrationFailureMarker(array $attempt): void
{
    $path = storagePath() . '/migration-failure.json';
    $temporary = $path . '-' . $attempt['id'] . '.part';
    $mask = umask(0077);
    try {
        $content = json_encode([
            'version' => $attempt['version_from'], 'fingerprint' => $attempt['fingerprint'],
        ], JSON_THROW_ON_ERROR);
        if (@file_put_contents($temporary, $content, LOCK_EX) !== strlen($content) || !@rename($temporary, $path)) {
            error_log('Could not persist migration failure marker.');
        }
    } finally {
        umask($mask);
        if (is_file($temporary)) {
            @unlink($temporary);
        }
    }
}

function hasMigrationFailureMarker(int $version, string $fingerprint): bool
{
    $path = storagePath() . '/migration-failure.json';
    if (!is_file($path) || is_link($path)) {
        return false;
    }
    $content = @file_get_contents($path, false, null, 0, 512);
    $data = $content === false ? null : json_decode($content, true);
    return ($data['version'] ?? null) === $version && ($data['fingerprint'] ?? null) === $fingerprint;
}

function applyJournaledDatabaseMigration(
    PDO $database,
    string $appDirectory,
    array $migrations,
    array &$attempt,
    int $started,
): void {
    $stepStarted = 0;
    migrateDatabase(
        $database,
        $appDirectory,
        $migrations,
        static function (int|string $step, ?array $changes) use (&$attempt, &$stepStarted): void {
            if ($changes === null) {
                $stepStarted = hrtime(true);
                $attempt['steps'][$step]['status'] = 'running';
                return;
            }
            $attempt['steps'][$step]['changes'] = $changes;
            $attempt['steps'][$step]['status'] = 'success';
            $attempt['steps'][$step]['duration_ms'] = intdiv(hrtime(true) - $stepStarted, 1_000_000);
        },
        static function () use ($database, &$attempt, $started): void {
            finishMigrationAttempt($database, $attempt, 'success', intdiv(hrtime(true) - $started, 1_000_000), null);
        },
    );
}

function failJournaledDatabaseMigration(PDO $database, array $attempt, int $started, Throwable $error): DatabaseMigrationException
{
    $message = databaseMigrationError($error);
    foreach ($attempt['steps'] as &$step) {
        $step['status'] = match ($step['status']) {
            'success' => 'rolled_back',
            'running' => 'failed',
            default => 'pending',
        };
    }
    unset($step);

    try {
        finishMigrationAttempt($database, $attempt, 'failed', intdiv(hrtime(true) - $started, 1_000_000), $message);
    } catch (Throwable) {
        error_log('Could not write failed attempt to the migration journal.');
    }
    if ($attempt['operation'] === 'migration') {
        writeMigrationFailureMarker($attempt);
    }
    error_log("SQLite migration {$attempt['id']} to v{$attempt['version_to']}: $message");
    return new DatabaseMigrationException($message);
}

function runDatabaseMigration(string $appDirectory, bool $retry = false, bool $notify = true): void
{
    $database = null;
    $noticeVersion = null;
    try {
        withDatabaseMigrationLock(static function () use ($appDirectory, $retry, &$database, &$noticeVersion): void {
            $migrations = loadDatabaseMigrations($appDirectory . '/migrations');
            $target = array_key_last($migrations);
            $database = openDatabase(true);
            $version = getDatabaseVersion($database);
            assertDatabaseMigrationVersion($database, $version, $target);
            $noticeVersion = $target;

            if ($version === $target) {
                createMigrationJournal($database);
                return;
            }
            $fingerprint = databaseMigrationFingerprint($migrations);
            if (!$retry && hasMigrationFailureMarker($version, $fingerprint)) {
                throw new DatabaseMigrationException('Предыдущая попытка обновления завершилась ошибкой. Требуется повтор.');
            }

            $attempt = newMigrationAttempt($version, $migrations, $version > 0 ? 'migrations' : null);
            $started = hrtime(true);
            try {
                createMigrationJournal($database);
                interruptMigrationAttempts($database, time());
            } catch (Throwable $error) {
                throw failJournaledDatabaseMigration($database, $attempt, $started, $error);
            }
            if (!$retry && migrationAttemptFailed($database, $version, $fingerprint)) {
                throw new DatabaseMigrationException('Предыдущая попытка обновления завершилась ошибкой. Требуется повтор.');
            }

            try {
                recordMigrationAttempt($database, $attempt);
                if ($attempt['backup'] !== null) {
                    try {
                        createDatabaseBackup($database, 'migrations', $attempt['backup']);
                    } catch (Throwable $error) {
                        $attempt['backup'] = null;
                        throw $error;
                    }
                    try {
                        pruneDatabaseBackupGroup('migrations', time(), true);
                    } catch (Throwable $error) {
                        error_log('Could not rotate migration backups: ' . databaseMigrationError($error));
                    }
                }
                applyJournaledDatabaseMigration($database, $appDirectory, $migrations, $attempt, $started);
                $marker = storagePath() . '/migration-failure.json';
                if (is_file($marker)) {
                    @unlink($marker);
                }
            } catch (Throwable $error) {
                throw failJournaledDatabaseMigration($database, $attempt, $started, $error);
            }
        });
    } finally {
        unset($database);
        if ($notify && $noticeVersion !== null) {
            dispatchMigrationNotices($noticeVersion);
        }
    }
}

function restoreDatabaseBackup(string $group, string $name, string $appDirectory, bool $notify = true): void
{
    $noticeVersion = null;
    try {
        withDatabaseMigrationLock(static function () use ($group, $name, $appDirectory, &$noticeVersion): void {
            $source = resolveDatabaseBackup($group, $name);
            $migrations = loadDatabaseMigrations($appDirectory . '/migrations');
            $target = array_key_last($migrations);
            $livePath = storagePath() . '/zerna.sqlite';
            if (is_link($livePath)) {
                throw new DatabaseMigrationException('Файл действующей базы недоступен для восстановления.');
            }
            $staged = $livePath . '.restore-' . bin2hex(random_bytes(16));
            $mask = umask(0077);
            try {
                $file = @fopen($staged, 'xb');
                if ($file === false) {
                    throw new DatabaseMigrationException('Не удалось подготовить файл для восстановления.');
                }
                fclose($file);
                if (!@copy($source, $staged)) {
                    throw new DatabaseMigrationException('Не удалось подготовить файл для восстановления.');
                }

                try {
                    $candidate = connectDatabaseFile($staged);
                    checkDatabaseBackup($candidate);
                    $candidateVersion = getDatabaseVersion($candidate);
                } catch (PDOException $error) {
                    throw new DatabaseMigrationException(databaseMigrationError($error));
                }
                assertDatabaseMigrationVersion($candidate, $candidateVersion, $target);

                $current = openDatabase();
                $noticeVersion = $target;
                if ($current->query('PRAGMA journal_mode')->fetchColumn() !== 'delete') {
                    throw new DatabaseMigrationException('Восстановление требует режима SQLite journal_mode=DELETE.');
                }
                $started = hrtime(true);
                $attempt = newMigrationAttempt($candidateVersion, $migrations, 'restores');
                $attempt['backup'] = databaseBackupName('restores', getDatabaseVersion($current), $target, $attempt['id'], $attempt['started_at']);
                createDatabaseBackup($current, 'restores', $attempt['backup']);
                createMigrationJournal($candidate);
                mergeMigrationJournal($current, $candidate);
                interruptMigrationAttempts($candidate, time());
                try {
                    if ($candidateVersion < $target) {
                        recordMigrationAttempt($candidate, $attempt);
                        applyJournaledDatabaseMigration($candidate, $appDirectory, $migrations, $attempt, $started);
                    }
                    pruneExpiredOrders($candidate, time(), true);
                    checkDatabaseBackup($candidate);
                } catch (Throwable $error) {
                    if ($candidateVersion < $target && getDatabaseVersion($current) <= $target) {
                        try {
                            createMigrationJournal($current);
                            recordMigrationAttempt($current, $attempt);
                            throw failJournaledDatabaseMigration($current, $attempt, $started, $error);
                        } catch (PDOException) {
                            error_log('Could not record failed restoration in the migration journal.');
                        }
                    }
                    error_log('SQLite restore failed: ' . databaseMigrationError($error));
                    throw new DatabaseMigrationException(databaseMigrationError($error));
                }

                unset($candidate, $current);
                if (is_file($livePath . '-journal') || is_file($livePath . '-wal') || !@rename($staged, $livePath)) {
                    throw new DatabaseMigrationException('Не удалось заменить файл базы. Текущая база сохранена.');
                }
                $marker = storagePath() . '/migration-failure.json';
                if (is_file($marker)) {
                    @unlink($marker);
                }
            } finally {
                unset($candidate, $current);
                umask($mask);
                if (is_file($staged)) {
                    @unlink($staged);
                }
            }
        });
    } finally {
        if ($notify && $noticeVersion !== null) {
            dispatchMigrationNotices($noticeVersion);
        }
    }
}
