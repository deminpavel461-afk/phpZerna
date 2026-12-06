<?php

declare(strict_types=1);

return [
    'title' => 'Рубрики и темы блога',
    'description' => 'Добавляет справочник рубрик и поле темы, сохраняя существующие статьи.',
    'apply' => static function (PDO $database): void {
        $database->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS blog_categories (
            slug TEXT PRIMARY KEY NOT NULL,
            label TEXT NOT NULL,
            name_key TEXT NOT NULL UNIQUE
        );

        INSERT OR IGNORE INTO blog_categories (slug, label, name_key) VALUES
            ('drinks', 'Напитки', 'напитки'), ('baking', 'Выпечка', 'выпечка'), ('home', 'Кофе дома', 'кофе дома');

        ALTER TABLE blog_articles RENAME TO blog_articles_v11;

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

        INSERT INTO blog_articles (id, slug, category, title, summary, intro, heading, body, image, alt, related, position, published, revision)
            SELECT id, slug, category, title, summary, intro, heading, body, image, alt, related, position, published, revision FROM blog_articles_v11;

        DROP TABLE blog_articles_v11;
        SQL);
    },
];
