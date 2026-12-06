<?php

declare(strict_types=1);

return [
    'title' => 'Отзывы гостей',
    'description' => 'Добавляет отзывы с оценками, фотографиями и настройкой публикации.',
    'apply' => static function (PDO $database): void {
        $database->exec(<<<'SQL'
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
        SQL);
    },
];
