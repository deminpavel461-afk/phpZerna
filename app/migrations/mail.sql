CREATE TABLE mail_settings (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    provider TEXT NOT NULL DEFAULT 'off' CHECK (provider IN ('off', 'yandex', 'gmail', 'mailpit')),
    sender TEXT NOT NULL DEFAULT '',
    recipient TEXT NOT NULL DEFAULT '',
    secret TEXT NOT NULL DEFAULT '',
    revision INTEGER NOT NULL DEFAULT 0
);

INSERT INTO mail_settings (id) VALUES (1);

CREATE TABLE mail_queue (
    id INTEGER PRIMARY KEY,
    kind TEXT NOT NULL CHECK (kind IN ('order_staff', 'order_customer', 'booking')),
    order_id INTEGER REFERENCES orders (id) ON DELETE CASCADE,
    request_key TEXT UNIQUE,
    request_hash TEXT,
    payload TEXT,
    created_at INTEGER NOT NULL,
    next_attempt INTEGER NOT NULL,
    attempts INTEGER NOT NULL DEFAULT 0,
    sent_at INTEGER,
    last_error TEXT,
    UNIQUE (order_id, kind)
);

CREATE INDEX mail_queue_pending ON mail_queue (next_attempt) WHERE sent_at IS NULL;
CREATE INDEX mail_queue_booking_expiry ON mail_queue (created_at) WHERE kind = 'booking';

CREATE TABLE booking_request_limits (
    client TEXT PRIMARY KEY,
    attempts INTEGER NOT NULL,
    expires INTEGER NOT NULL
);
