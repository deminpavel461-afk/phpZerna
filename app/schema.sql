CREATE TABLE IF NOT EXISTS contacts (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    city TEXT NOT NULL,
    street TEXT NOT NULL,
    short_address TEXT NOT NULL,
    phone TEXT NOT NULL DEFAULT '',
    map_url TEXT NOT NULL,
    map_image TEXT NOT NULL DEFAULT '',
    revision INTEGER NOT NULL DEFAULT 1,
    landmark TEXT NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS opening_hours (
    day INTEGER PRIMARY KEY CHECK (day BETWEEN 1 AND 7),
    opens TEXT,
    closes TEXT,
    CHECK ((opens IS NULL) = (closes IS NULL))
);

CREATE TABLE IF NOT EXISTS menu_subcategories (
    id INTEGER PRIMARY KEY,
    category TEXT NOT NULL,
    name TEXT NOT NULL,
    name_key TEXT NOT NULL,
    position INTEGER NOT NULL DEFAULT 0,
    UNIQUE (category, name_key)
);

CREATE TABLE IF NOT EXISTS items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    section TEXT NOT NULL CHECK (section IN ('menu', 'catalog')),
    category TEXT NOT NULL,
    name TEXT NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    image TEXT NOT NULL DEFAULT '',
    price INTEGER NOT NULL CHECK (price >= 0),
    position INTEGER NOT NULL DEFAULT 0,
    visible INTEGER NOT NULL DEFAULT 1 CHECK (visible IN (0, 1)),
    available INTEGER NOT NULL DEFAULT 1 CHECK (available IN (0, 1)),
    revision INTEGER NOT NULL DEFAULT 1,
    subcategory_id INTEGER REFERENCES menu_subcategories(id)
);

CREATE TABLE IF NOT EXISTS menu_variants (
    item_id INTEGER NOT NULL REFERENCES items(id) ON DELETE CASCADE,
    volume INTEGER NOT NULL CHECK (volume > 0),
    price INTEGER NOT NULL CHECK (price >= 0),
    PRIMARY KEY (item_id, volume)
);

CREATE TABLE IF NOT EXISTS admin_account (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    password_hash TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS login_limits (
    client TEXT PRIMARY KEY,
    attempts INTEGER NOT NULL,
    expires INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS landing_copy (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    revision INTEGER NOT NULL DEFAULT 0,
    overrides TEXT NOT NULL DEFAULT '{}'
);

CREATE TABLE IF NOT EXISTS orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    request_key TEXT NOT NULL UNIQUE,
    request_hash TEXT NOT NULL,
    first_name TEXT NOT NULL,
    last_name TEXT NOT NULL,
    phone TEXT NOT NULL,
    email TEXT NOT NULL,
    address TEXT NOT NULL,
    comment TEXT NOT NULL DEFAULT '',
    subtotal INTEGER NOT NULL CHECK (subtotal >= 0),
    status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'confirmed', 'preparing', 'courier', 'delivered', 'cancelled')),
    revision INTEGER NOT NULL DEFAULT 1,
    created_at INTEGER NOT NULL,
    delivery_fee INTEGER CHECK (delivery_fee >= 0)
);

CREATE INDEX IF NOT EXISTS orders_status_created ON orders(status, created_at, id);
CREATE INDEX IF NOT EXISTS orders_created ON orders(created_at, id);

CREATE TABLE IF NOT EXISTS order_items (
    id INTEGER PRIMARY KEY,
    order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    item_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    volume INTEGER CHECK (volume > 0),
    unit_price INTEGER NOT NULL CHECK (unit_price >= 0),
    quantity INTEGER NOT NULL CHECK (quantity BETWEEN 1 AND 99)
);

CREATE INDEX IF NOT EXISTS order_items_order ON order_items(order_id, id);

CREATE TABLE IF NOT EXISTS order_events (
    id INTEGER PRIMARY KEY,
    order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    status TEXT CHECK (status IN ('new', 'confirmed', 'preparing', 'courier', 'delivered', 'cancelled')),
    message TEXT NOT NULL DEFAULT '',
    created_at INTEGER NOT NULL,
    CHECK (status IS NOT NULL OR message <> '')
);

CREATE INDEX IF NOT EXISTS order_events_order ON order_events(order_id, id);

CREATE TABLE IF NOT EXISTS order_request_limits (
    client TEXT PRIMARY KEY,
    attempts INTEGER NOT NULL,
    expires INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS mail_settings (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    provider TEXT NOT NULL DEFAULT 'off' CHECK (provider IN ('off', 'yandex', 'gmail', 'mailpit')),
    sender TEXT NOT NULL DEFAULT '',
    recipient TEXT NOT NULL DEFAULT '',
    secret TEXT NOT NULL DEFAULT '',
    revision INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS mail_queue (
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
    failed_at INTEGER,
    UNIQUE (order_id, kind)
);

CREATE INDEX IF NOT EXISTS mail_queue_pending ON mail_queue (next_attempt) WHERE sent_at IS NULL AND failed_at IS NULL;
CREATE INDEX IF NOT EXISTS mail_queue_booking_expiry ON mail_queue (created_at) WHERE kind = 'booking';

CREATE TABLE IF NOT EXISTS booking_request_limits (
    client TEXT PRIMARY KEY,
    attempts INTEGER NOT NULL,
    expires INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS customer_mail_quota (
    order_id INTEGER PRIMARY KEY,
    recipient_hash TEXT NOT NULL,
    created_at INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS customer_mail_quota_expiry ON customer_mail_quota (created_at);

CREATE TABLE IF NOT EXISTS reviews (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    author TEXT NOT NULL,
    rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    body TEXT NOT NULL,
    source TEXT NOT NULL DEFAULT '',
    image TEXT NOT NULL DEFAULT '',
    published INTEGER NOT NULL DEFAULT 1 CHECK (published IN (0, 1)),
    revision INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS blog_categories (
    slug TEXT PRIMARY KEY NOT NULL,
    label TEXT NOT NULL,
    name_key TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS blog_articles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    slug TEXT NOT NULL UNIQUE,
    category TEXT NOT NULL REFERENCES blog_categories(slug),
    topic TEXT NOT NULL DEFAULT '',
    title TEXT NOT NULL,
    summary TEXT NOT NULL,
    intro TEXT NOT NULL,
    heading TEXT NOT NULL DEFAULT '',
    body TEXT NOT NULL DEFAULT '',
    image TEXT NOT NULL DEFAULT '',
    alt TEXT NOT NULL DEFAULT '',
    related TEXT NOT NULL DEFAULT '',
    position INTEGER NOT NULL DEFAULT 0 CHECK (position >= 0),
    published INTEGER NOT NULL DEFAULT 0 CHECK (published IN (0, 1)),
    revision INTEGER NOT NULL DEFAULT 1
);
