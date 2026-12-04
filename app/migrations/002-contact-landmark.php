<?php

declare(strict_types=1);

return [
    'title' => 'Ориентир у кофейни',
    'description' => 'Добавляет поле ориентира и заполняет его для исходного адреса.',
    'apply' => static function (PDO $database): void {
        if (!migrationTableExists($database, 'contacts') || migrationColumnExists($database, 'contacts', 'landmark')) {
            return;
        }
        addMigrationColumn($database, 'contacts', 'landmark', "TEXT NOT NULL DEFAULT ''");
        $database->prepare("UPDATE contacts SET landmark = ? WHERE city = ? AND street = ?")
            ->execute(['Ориентир — Сиреневый бульвар', 'Санкт-Петербург', 'проспект Художников, 43/14']);
    },
];
