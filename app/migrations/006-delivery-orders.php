<?php

declare(strict_types=1);

return [
    'title' => 'Заказы с доставкой',
    'description' => 'Создаёт таблицы заказов, позиций, событий и лимитов приёма.',
    'apply' => static function (PDO $database): void {
        $database->exec(<<<'SQL'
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
            created_at INTEGER NOT NULL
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
        SQL);
    },
];
