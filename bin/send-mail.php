<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/core/database.php';
require dirname(__DIR__) . '/app/core/http.php';
require dirname(__DIR__) . '/app/models/mail.php';
require dirname(__DIR__) . '/app/models/orders.php';
require dirname(__DIR__) . '/app/services/mail.php';

umask(0077);
try {
    $lock = fopen(storagePath() . '/mail-worker.lock', 'c');
    if ($lock === false) {
        throw new RuntimeException('Could not open the mail worker lock.');
    }
    if (!flock($lock, LOCK_EX | LOCK_NB)) {
        exit;
    }
    $database = openDatabase();
    $database->exec('PRAGMA secure_delete = ON');
    $now = time();
    pruneBookingMail($database, $now);
    pruneCustomerMailQuota($database, $now);
    foreach (pendingMail($database, $now) as $job) {
        $settings = getMailSettings($database);
        if (!mailEnabled($settings)) {
            break;
        }
        $message = queuedMailMessage($database, $settings, $job);
        $identifier = hash('sha256', $job['kind'] . ':' . $job['id'] . ':' . $job['created_at']);
        [$error, $retryable] = $message === [] ? ['', false] : sendSmtpMail($settings, ...$message, messageId: $identifier);
        if ($error === '') {
            markMailSent($database, (int) $job['id'], time());
        } else {
            recordMailFailure($database, $job, $error, $retryable, time());
        }
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Mail worker failed (' . get_class($error) . ").\n");
    exit(1);
}
