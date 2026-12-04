<?php

declare(strict_types=1);

return [
    'title' => 'Защита почтовой очереди',
    'description' => 'Добавляет статус окончательного сбоя и лимиты писем клиентам.',
    'apply' => static function (PDO $database): void {
        if (migrationTableExists($database, 'mail_queue')) {
            addMigrationColumn($database, 'mail_queue', 'failed_at', 'INTEGER');
            $database->exec(<<<'SQL'
            DROP INDEX IF EXISTS mail_queue_pending;
            CREATE INDEX mail_queue_pending ON mail_queue (next_attempt)
                WHERE sent_at IS NULL AND failed_at IS NULL;
            SQL);
            if (migrationTableExists($database, 'orders')) {
                $database->exec(<<<'SQL'
                DELETE FROM mail_queue
                WHERE kind = 'order_customer' AND sent_at IS NULL
                    AND order_id IN (SELECT id FROM orders WHERE status IN ('new', 'cancelled'));
                SQL);
            }
        }

        $database->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS customer_mail_quota (
            order_id INTEGER PRIMARY KEY,
            recipient_hash TEXT NOT NULL,
            created_at INTEGER NOT NULL
        );

        CREATE INDEX IF NOT EXISTS customer_mail_quota_expiry ON customer_mail_quota (created_at);
        SQL);
    },
];
