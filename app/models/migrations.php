<?php

declare(strict_types=1);

function createMigrationJournal(PDO $database): void
{
    $database->exec("CREATE TABLE IF NOT EXISTS schema_migration_attempts (
        id TEXT PRIMARY KEY,
        version_from INTEGER NOT NULL,
        version_to INTEGER NOT NULL,
        fingerprint TEXT NOT NULL,
        started_at INTEGER NOT NULL,
        duration_ms INTEGER,
        operation TEXT NOT NULL CHECK (operation IN ('migration', 'restore')),
        status TEXT NOT NULL CHECK (status IN ('running', 'success', 'failed')),
        steps TEXT NOT NULL,
        backup TEXT,
        error TEXT,
        read_at INTEGER,
        mail_status TEXT NOT NULL DEFAULT 'pending',
        mail_started_at INTEGER,
        mail_error TEXT
    )");
    $database->exec('CREATE INDEX IF NOT EXISTS schema_migration_attempts_recent
        ON schema_migration_attempts (started_at DESC, id)');
}

function recordMigrationAttempt(PDO $database, array $attempt): void
{
    $database->prepare("INSERT INTO schema_migration_attempts
        (id, version_from, version_to, fingerprint, started_at, operation, status, steps, backup)
        VALUES (?, ?, ?, ?, ?, ?, 'running', ?, ?)")
        ->execute([$attempt['id'], $attempt['version_from'], $attempt['version_to'], $attempt['fingerprint'],
            $attempt['started_at'], $attempt['operation'], json_encode($attempt['steps'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $attempt['backup']]);
}

function finishMigrationAttempt(PDO $database, array $attempt, string $status, int $duration, ?string $error): void
{
    $database->prepare("UPDATE schema_migration_attempts SET status = ?, duration_ms = ?, steps = ?, backup = ?, error = ?
        WHERE id = ? AND status = 'running'")
        ->execute([$status, $duration, json_encode($attempt['steps'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $attempt['backup'], $error, $attempt['id']]);
}

function interruptMigrationAttempts(PDO $database, int $now): void
{
    $database->prepare("UPDATE schema_migration_attempts SET status = 'failed',
        error = 'Предыдущая попытка прервана. Проверьте состояние хостинга и повторите вручную.',
        duration_ms = max(0, (? - started_at) * 1000) WHERE status = 'running'")->execute([$now]);
}

function migrationAttemptFailed(PDO $database, int $version, string $fingerprint): bool
{
    $query = $database->prepare("SELECT 1 FROM schema_migration_attempts
        WHERE version_from = ? AND fingerprint = ? AND operation = 'migration' AND status = 'failed' LIMIT 1");
    $query->execute([$version, $fingerprint]);
    return $query->fetchColumn() !== false;
}

function pendingMigrationNotices(PDO $database): array
{
    return $database->query("SELECT * FROM schema_migration_attempts WHERE status IN ('success', 'failed')
        AND mail_status = 'pending' ORDER BY started_at, id")->fetchAll();
}

function claimMigrationNotice(PDO $database, string $id, int $now): bool
{
    $query = $database->prepare("UPDATE schema_migration_attempts SET mail_status = 'sending', mail_started_at = ?
        WHERE id = ? AND mail_status = 'pending'");
    $query->execute([$now, $id]);
    return $query->rowCount() === 1;
}

function interruptMigrationNotices(PDO $database, int $cutoff): void
{
    $database->prepare("UPDATE schema_migration_attempts SET mail_status = 'failed',
        mail_error = 'Отправка прервана. Проверьте рабочий ящик.'
        WHERE mail_status = 'sending' AND mail_started_at < ?")->execute([$cutoff]);
}

function finishMigrationNotice(PDO $database, string $id, string $status, ?string $error): void
{
    $database->prepare("UPDATE schema_migration_attempts SET mail_status = ?, mail_error = ?
        WHERE id = ? AND mail_status = 'sending'")->execute([$status, $error, $id]);
}

function mergeMigrationJournal(PDO $source, PDO $destination): void
{
    if (!migrationTableExists($source, 'schema_migration_attempts')) {
        return;
    }
    $query = $destination->prepare('INSERT OR REPLACE INTO schema_migration_attempts
        (id, version_from, version_to, fingerprint, started_at, duration_ms, operation, status, steps, backup, error, read_at, mail_status, mail_started_at, mail_error)
        VALUES (:id, :version_from, :version_to, :fingerprint, :started_at, :duration_ms, :operation, :status, :steps, :backup, :error, :read_at, :mail_status, :mail_started_at, :mail_error)');
    foreach ($source->query('SELECT * FROM schema_migration_attempts') as $attempt) {
        $query->execute($attempt);
    }
}

function listMigrationAttempts(PDO $database, int $page, ?string $selected): array
{
    if ($selected !== null) {
        $query = $database->prepare('SELECT * FROM schema_migration_attempts WHERE id = ?');
        $query->execute([$selected]);
        return $query->fetchAll();
    }

    $query = $database->prepare('SELECT * FROM schema_migration_attempts ORDER BY started_at DESC, id DESC LIMIT 21 OFFSET ?');
    $query->bindValue(1, ($page - 1) * 20, PDO::PARAM_INT);
    $query->execute();
    return $query->fetchAll();
}

function latestUnreadMigration(PDO $database): ?array
{
    $attempt = $database->query("SELECT id, version_to, steps FROM schema_migration_attempts
        WHERE status = 'success' AND version_from > 0 AND read_at IS NULL ORDER BY started_at DESC, id DESC LIMIT 1")->fetch();
    return $attempt === false ? null : $attempt;
}

function markMigrationAttemptRead(PDO $database, string $id, int $time): void
{
    $database->prepare("UPDATE schema_migration_attempts SET read_at = ?
        WHERE id = ? AND status = 'success' AND read_at IS NULL")->execute([$time, $id]);
}
