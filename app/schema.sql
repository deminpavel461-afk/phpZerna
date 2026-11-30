CREATE TABLE contacts (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    city TEXT NOT NULL,
    street TEXT NOT NULL,
    short_address TEXT NOT NULL,
    phone TEXT NOT NULL DEFAULT '',
    map_url TEXT NOT NULL,
    map_image TEXT NOT NULL DEFAULT '',
    revision INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE opening_hours (
    day INTEGER PRIMARY KEY CHECK (day BETWEEN 1 AND 7),
    opens TEXT,
    closes TEXT,
    CHECK ((opens IS NULL) = (closes IS NULL))
);

CREATE TABLE items (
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
    revision INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE menu_variants (
    item_id INTEGER NOT NULL REFERENCES items(id) ON DELETE CASCADE,
    volume INTEGER NOT NULL CHECK (volume > 0),
    price INTEGER NOT NULL CHECK (price >= 0),
    PRIMARY KEY (item_id, volume)
);

CREATE TABLE admin_account (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    password_hash TEXT NOT NULL
);

CREATE TABLE login_limits (
    client TEXT PRIMARY KEY,
    attempts INTEGER NOT NULL,
    expires INTEGER NOT NULL
);
