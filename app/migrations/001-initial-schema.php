<?php

declare(strict_types=1);

return [
    'title' => 'Начальная схема',
    'description' => 'Создаёт контакты, график, меню и таблицы входа. Добавляет исходные записи.',
    'apply' => static function (PDO $database): void {
        $database->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS contacts (
            id INTEGER PRIMARY KEY CHECK (id = 1),
            city TEXT NOT NULL,
            street TEXT NOT NULL,
            short_address TEXT NOT NULL,
            phone TEXT NOT NULL DEFAULT '',
            map_url TEXT NOT NULL,
            map_image TEXT NOT NULL DEFAULT '',
            revision INTEGER NOT NULL DEFAULT 1
        );

        CREATE TABLE IF NOT EXISTS opening_hours (
            day INTEGER PRIMARY KEY CHECK (day BETWEEN 1 AND 7),
            opens TEXT,
            closes TEXT,
            CHECK ((opens IS NULL) = (closes IS NULL))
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
            revision INTEGER NOT NULL DEFAULT 1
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

        INSERT OR IGNORE INTO contacts (id, city, street, short_address, map_url, map_image) VALUES
            (1, 'Санкт-Петербург', 'проспект Художников, 43/14', 'Художников 43/14',
             'https://yandex.ru/maps/2/saint-petersburg/?mode=routes&rtext=~60.053516%2C30.358852&rtt=pd',
             'assets/images/neighborhood.webp');

        INSERT OR IGNORE INTO opening_hours VALUES
            (1, '09:00', '22:00'), (2, '09:00', '22:00'), (3, '09:00', '22:00'),
            (4, '09:00', '22:00'), (5, '09:00', '22:00'), (6, '09:00', '22:00'),
            (7, '09:00', '22:00');

        INSERT OR IGNORE INTO items (id, section, category, name, image, price, position) VALUES
            (1, 'menu', 'coffee', 'Капучино', 'assets/images/cappuccino-full.webp', 260, 10),
            (2, 'menu', 'bakery', 'Миндальный круассан', 'assets/images/croissant-full.webp', 290, 20),
            (3, 'menu', 'desserts', 'Сырники', 'assets/images/syrniki-full.webp', 390, 30);

        INSERT OR IGNORE INTO menu_variants VALUES (1, 200, 260), (1, 300, 310), (1, 400, 360);
        SQL);
    },
];
