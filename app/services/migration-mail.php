<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/http.php';
require_once __DIR__ . '/../models/mail.php';
require_once __DIR__ . '/mail.php';

function migrationJournalPath(string $id): string
{
    return '/admin/migrations?attempt=' . rawurlencode($id) . '#attempt-' . rawurlencode($id);
}

function migrationJournalUrl(string $id): string
{
    $path = migrationJournalPath($id);
    $origin = rtrim(getenv('ZERNA_SITE_URL') ?: getPublicSiteOrigin(), '/');
    $parts = parse_url($origin);
    if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])
        || array_intersect_key($parts, array_flip(['user', 'pass', 'query', 'fragment', 'path']))
        || filter_var($origin, FILTER_VALIDATE_URL) === false) {
        return $path;
    }
    return $origin . $path;
}

function dispatchMigrationNotices(int $targetVersion): void
{
    try {
        $pending = withDatabaseMigrationLock(static function () use ($targetVersion): array {
            $database = openDatabase();
            if (getDatabaseVersion($database) > $targetVersion || !migrationTableExists($database, 'schema_migration_attempts')) {
                return [];
            }
            interruptMigrationNotices($database, time() - 300);
            return pendingMigrationNotices($database);
        });

        foreach ($pending as $attempt) {
            $settings = withDatabaseMigrationLock(static function () use ($attempt, $targetVersion): ?array {
                $database = openDatabase();
                if (getDatabaseVersion($database) > $targetVersion || !claimMigrationNotice($database, $attempt['id'], time())) {
                    return null;
                }
                return migrationTableExists($database, 'mail_settings') ? getMailSettings($database) : [];
            });
            if ($settings === null) {
                continue;
            }

            [$status, $error] = sendMigrationNotice($attempt, $settings);
            withDatabaseMigrationLock(static function () use ($attempt, $targetVersion, $status, $error): void {
                $database = openDatabase();
                if (getDatabaseVersion($database) <= $targetVersion) {
                    finishMigrationNotice($database, $attempt['id'], $status, $error);
                }
            });
            if ($error !== null) {
                error_log("Migration notice {$attempt['id']}: $error");
            }
        }
    } catch (Throwable) {
        error_log('Could not process migration notices.');
    }
}

function sendMigrationNotice(array $attempt, array $settings): array
{
    if ($settings === [] || !mailEnabled($settings) || !validMailAddress($settings['recipient'])) {
        return ['skipped', 'Почта для уведомлений не настроена.'];
    }

    try {
        $steps = json_decode($attempt['steps'], true, 32, JSON_THROW_ON_ERROR);
        ob_start();
        try {
            render('mail/migration-result', [
                'attempt' => $attempt, 'steps' => $steps, 'journalUrl' => migrationJournalUrl($attempt['id']),
            ]);
            $body = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $subject = ($attempt['status'] === 'success' ? 'База обновлена до версии ' : 'Ошибка обновления базы до версии ')
            . $attempt['version_to'];
        [$error] = sendSmtpMail($settings, $settings['recipient'], $subject, $body, 'migration-' . $attempt['id']);
        return $error === '' ? ['sent', null] : ['failed', $error];
    } catch (Throwable) {
        return ['failed', 'Не удалось сформировать или отправить уведомление.'];
    }
}
