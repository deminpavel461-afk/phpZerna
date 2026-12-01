ALTER TABLE mail_queue ADD COLUMN failed_at INTEGER;

DROP INDEX mail_queue_pending;
CREATE INDEX mail_queue_pending ON mail_queue (next_attempt)
    WHERE sent_at IS NULL AND failed_at IS NULL;

DELETE FROM mail_queue
WHERE kind = 'order_customer' AND sent_at IS NULL
    AND order_id IN (SELECT id FROM orders WHERE status IN ('new', 'cancelled'));

CREATE TABLE customer_mail_quota (
    order_id INTEGER PRIMARY KEY,
    recipient_hash TEXT NOT NULL,
    created_at INTEGER NOT NULL
);

CREATE INDEX customer_mail_quota_expiry ON customer_mail_quota (created_at);
