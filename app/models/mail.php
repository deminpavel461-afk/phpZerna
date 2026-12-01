<?php

declare(strict_types=1);

function getMailSettings(PDO $database): array
{
    return $database->query('SELECT provider, sender, recipient, secret, revision FROM mail_settings WHERE id = 1')->fetch();
}

function saveMailSettings(PDO $database, array $settings, string $secret, int $revision): bool
{
    $statement = $database->prepare('UPDATE mail_settings
        SET provider = ?, sender = ?, recipient = ?, secret = ?, revision = revision + 1 WHERE id = 1 AND revision = ?');
    $statement->execute([$settings['provider'], $settings['sender'], $settings['recipient'], $secret, $revision]);
    return $statement->rowCount() === 1;
}

function queueDeliveryMail(PDO $database, int $number, int $now): void
{
    $database->prepare("INSERT INTO mail_queue (kind, order_id, created_at, next_attempt)
        SELECT kinds.kind, ?, ?, ?
        FROM (SELECT 'order_staff' AS kind UNION ALL SELECT 'order_customer') kinds
        WHERE (SELECT provider FROM mail_settings WHERE id = 1) IN ('yandex', 'gmail', ?)")->execute([
            $number, $now, $now, getenv('ZERNA_MAILPIT') === '1' ? 'mailpit' : null,
        ]);
}

function getOrderMailData(PDO $database, int $number): array
{
    $database->beginTransaction();
    try {
        $statement = $database->prepare('SELECT email, subtotal, delivery_fee FROM orders WHERE id = ?');
        $statement->execute([$number]);
        $order = $statement->fetch();
        if ($order) {
            $order['items'] = getOrderItems($database, $number);
        }
        $database->commit();
        return $order ?: [];
    } catch (Throwable $error) {
        $database->rollBack();
        throw $error;
    }
}

function reserveBookingAttempt(PDO $database, string $client, int $now): bool
{
    $database->prepare('DELETE FROM booking_request_limits WHERE expires <= ?')->execute([$now]);
    $statement = $database->prepare('INSERT INTO booking_request_limits (client, attempts, expires) VALUES (?, 1, ?)
        ON CONFLICT (client) DO UPDATE SET attempts = attempts + 1 WHERE attempts < 5');
    $statement->execute([$client, $now + 600]);
    return $statement->rowCount() === 1;
}

function queueBookingMail(PDO $database, array $booking, string $key, int $now): int
{
    $payload = json_encode($booking, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $fingerprint = hash('sha256', $payload);
    $database->exec('BEGIN IMMEDIATE');
    try {
        $previous = $database->prepare('SELECT request_hash FROM mail_queue WHERE request_key = ?');
        $previous->execute([$key]);
        $saved = $previous->fetchColumn();
        if ($saved !== false) {
            $status = hash_equals($saved, $fingerprint) ? 200 : 409;
        } elseif (!mailEnabled(getMailSettings($database))) {
            $status = 503;
        } else {
            $database->prepare("INSERT INTO mail_queue (kind, request_key, request_hash, payload, created_at, next_attempt)
                VALUES ('booking', ?, ?, ?, ?, ?)")->execute([$key, $fingerprint, $payload, $now, $now]);
            $status = 201;
        }
        $database->exec('COMMIT');
        return $status;
    } catch (Throwable $error) {
        $database->exec('ROLLBACK');
        throw $error;
    }
}

function pendingMailCount(PDO $database): int
{
    return (int) $database->query('SELECT count(*) FROM mail_queue WHERE sent_at IS NULL')->fetchColumn();
}

function lastMailFailure(PDO $database): string
{
    return $database->query('SELECT last_error FROM mail_queue WHERE sent_at IS NULL AND last_error IS NOT NULL
        ORDER BY next_attempt DESC LIMIT 1')->fetchColumn() ?: '';
}

function pendingMail(PDO $database, int $now): array
{
    $statement = $database->prepare('SELECT * FROM mail_queue WHERE sent_at IS NULL AND next_attempt <= ?
        ORDER BY next_attempt, id LIMIT 10');
    $statement->execute([$now]);
    return $statement->fetchAll();
}

function deferMail(PDO $database, array $job, string $failure, int $now): void
{
    $delay = min(3600, 60 * (2 ** min((int) $job['attempts'], 6)));
    $database->prepare('UPDATE mail_queue SET attempts = attempts + 1, next_attempt = ?, last_error = ? WHERE id = ?')
        ->execute([$now + $delay, $failure, $job['id']]);
}

function markMailSent(PDO $database, int $id, int $now): void
{
    $database->prepare('UPDATE mail_queue SET sent_at = ?, payload = NULL, last_error = NULL WHERE id = ?')
        ->execute([$now, $id]);
}

function pruneBookingMail(PDO $database, int $now): void
{
    $database->prepare("DELETE FROM mail_queue WHERE kind = 'booking' AND created_at <= ?")
        ->execute([$now - BOOKING_MAIL_RETENTION_DAYS * 86400]);
}
