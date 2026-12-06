<?php

declare(strict_types=1);

return [
    'title' => 'Управление блогом',
    'description' => 'Добавляет статьи блога и переносит четыре опубликованные публикации.',
    'apply' => static function (PDO $database): void {
        $database->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS blog_articles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT NOT NULL UNIQUE,
            category TEXT NOT NULL CHECK (category IN ('drinks', 'baking', 'home')),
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

        INSERT OR IGNORE INTO blog_articles (slug, category, title, summary, intro, heading, body, image, alt, related, position, published)
        VALUES
            ('cappuccino', 'drinks', 'Почему капучино такой мягкий', 'Что меняют молоко, пенка и пропорции эспрессо.', 'Два глотка из одной чашки могут ощущаться по-разному: сначала лёгкая пенка, затем кофе с молоком. Попробуйте дать напитку немного остыть и сделать ещё глоток.', 'На что обратить внимание', 'Сначала оцените текстуру пенки. Затем обратите внимание, насколько явно чувствуется эспрессо и как долго остаётся его послевкусие.', 'assets/images/blog-cappuccino-960w.webp', 'Чашка капучино с рисунком на пенке', 'latte-flat-white', 0, 1),
            ('latte-flat-white', 'drinks', 'Латте и флэт уайт', 'В каком напитке заметнее вкус эспрессо.', 'В обоих напитках есть эспрессо и молоко. Сравните, как ощущается кофе в первом глотке и какой вкус остаётся после него.', 'Как сравнить напитки', 'Если хочется более мягкого молочного вкуса, начните с латте. Если важно, чтобы вкус кофе отчётливее чувствовался за молоком, попробуйте флэт уайт.', 'assets/images/blog-flat-white-960w.webp', 'Кофе с молоком в керамической чашке', 'cappuccino', 10, 1),
            ('coffee-croissant', 'baking', 'Кофе к круассану', 'Как подобрать напиток к миндальной начинке.', 'Миндальный круассан можно попробовать с чёрным кофе или с капучино. Начните с небольшого кусочка и сделайте глоток.', 'Попробуйте два сочетания', 'С чёрным кофе легче заметить контраст со сладкой начинкой. С капучино попробуйте проследить, как миндаль сочетается с молочным вкусом напитка.', 'assets/images/blog-croissant-960w.webp', 'Круассан на тарелке', 'latte-flat-white', 20, 1),
            ('coffee-roasting', 'home', 'Что даёт обжарка', 'Как степень обжарки меняет вкус в чашке.', 'Возьмите два кофе разной обжарки и заварите их одним способом. Тогда проще заметить, в какой чашке вкус кажется ярче, а в какой сильнее ощущаются горчинка и послевкусие.', 'Как сравнить кофе дома', 'Используйте одинаковое количество кофе и воды. Попробуйте обе чашки сначала тёплыми, а затем после остывания и запишите, что заметили.', 'assets/images/blog-roast-960w.webp', 'Обжаренные кофейные зёрна', 'cappuccino', 30, 1);
        SQL);
    },
];
