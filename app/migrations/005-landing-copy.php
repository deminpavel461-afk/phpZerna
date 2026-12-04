<?php

declare(strict_types=1);

return [
    'title' => 'Тексты лендинга',
    'description' => 'Добавляет таблицу публикаций визуального редактора.',
    'apply' => static function (PDO $database): void {
        $database->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS landing_copy (
            id INTEGER PRIMARY KEY CHECK (id = 1),
            revision INTEGER NOT NULL DEFAULT 0,
            overrides TEXT NOT NULL DEFAULT '{}'
        );

        INSERT OR IGNORE INTO landing_copy (id) VALUES (1);
        SQL);
    },
];
