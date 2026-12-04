<?php

declare(strict_types=1);

return [
    'title' => 'Подкатегория позиции',
    'description' => 'Добавляет текстовую подкатегорию меню.',
    'apply' => static function (PDO $database): void {
        if (!migrationColumnExists($database, 'items', 'subcategory_id')) {
            addMigrationColumn($database, 'items', 'subcategory', "TEXT NOT NULL DEFAULT ''");
        }
    },
];
