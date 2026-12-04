<?php

declare(strict_types=1);

return [
    'title' => 'Справочник подкатегорий',
    'description' => 'Переносит текстовые подкатегории в отдельную таблицу и связывает с ней позиции.',
    'apply' => static function (PDO $database): void {
        if (!migrationTableExists($database, 'items') || !migrationColumnExists($database, 'items', 'subcategory')) {
            return;
        }

        $database->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS menu_subcategories (
            id INTEGER PRIMARY KEY,
            category TEXT NOT NULL,
            name TEXT NOT NULL,
            name_key TEXT NOT NULL,
            position INTEGER NOT NULL DEFAULT 0,
            UNIQUE (category, name_key)
        );
        SQL);
        addMigrationColumn($database, 'items', 'subcategory_id', 'INTEGER REFERENCES menu_subcategories(id)');

        $insertSubcategory = $database->prepare('INSERT OR IGNORE INTO menu_subcategories (category, name, name_key, position) VALUES (?, ?, ?, ?)');
        $assignSubcategory = $database->prepare('UPDATE items SET subcategory_id =
            (SELECT id FROM menu_subcategories WHERE category = ? AND name_key = ?) WHERE id = ?');
        $defaultCoffeeGroups = [
            'эспрессо' => 'Классический кофе', 'доппио' => 'Классический кофе',
            'капучино' => 'Кофе с молоком', 'латте' => 'Кофе с молоком',
        ];
        foreach (['Классический кофе', 'Кофе с молоком'] as $index => $name) {
            $insertSubcategory->execute(['coffee', $name, mb_strtolower($name, 'UTF-8'), ($index + 1) * 10]);
        }
        $oldMenuItems = $database->query("SELECT id, category, name, subcategory FROM items WHERE section = 'menu' AND subcategory_id IS NULL ORDER BY id")->fetchAll();
        foreach ($oldMenuItems as $oldItem) {
            $name = trim($oldItem['subcategory']);
            if ($name === '' && $oldItem['category'] === 'coffee') {
                $name = $defaultCoffeeGroups[mb_strtolower($oldItem['name'], 'UTF-8')] ?? '';
            }
            if ($name !== '') {
                $key = mb_strtolower($name, 'UTF-8');
                $insertSubcategory->execute([$oldItem['category'], $name, $key, 30]);
                $assignSubcategory->execute([$oldItem['category'], $key, $oldItem['id']]);
            }
        }
        $database->exec('ALTER TABLE items DROP COLUMN subcategory');
    },
];
