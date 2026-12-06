INSERT INTO contacts (id, city, street, short_address, map_url, map_image, landmark) VALUES
    (1, 'Санкт-Петербург', 'проспект Художников, 43/14', 'Художников 43/14',
     'https://yandex.ru/maps/2/saint-petersburg/?mode=routes&rtext=~60.053516%2C30.358852&rtt=pd',
     'assets/images/neighborhood.webp', 'Ориентир — Сиреневый бульвар');

INSERT INTO opening_hours VALUES
    (1, '09:00', '22:00'), (2, '09:00', '22:00'), (3, '09:00', '22:00'),
    (4, '09:00', '22:00'), (5, '09:00', '22:00'), (6, '09:00', '22:00'),
    (7, '09:00', '22:00');

INSERT INTO menu_subcategories (id, category, name, name_key, position) VALUES
    (1, 'coffee', 'Классический кофе', 'классический кофе', 10),
    (2, 'coffee', 'Кофе с молоком', 'кофе с молоком', 20);

INSERT INTO items (id, section, category, name, image, price, position, subcategory_id) VALUES
    (1, 'menu', 'coffee', 'Капучино', 'assets/images/cappuccino-full.webp', 260, 10, 2),
    (2, 'menu', 'bakery', 'Миндальный круассан', 'assets/images/croissant-full.webp', 290, 20, NULL),
    (3, 'menu', 'desserts', 'Сырники', 'assets/images/syrniki-full.webp', 390, 30, NULL);

INSERT INTO menu_variants VALUES (1, 200, 260), (1, 300, 310), (1, 400, 360);

INSERT INTO landing_copy (id) VALUES (1);
INSERT INTO mail_settings (id) VALUES (1);

INSERT OR IGNORE INTO blog_categories (slug, label, name_key) VALUES
    ('drinks', 'Напитки', 'напитки'), ('baking', 'Выпечка', 'выпечка'), ('home', 'Кофе дома', 'кофе дома');

INSERT OR IGNORE INTO blog_articles (slug, category, title, summary, intro, heading, body, image, alt, related, position, published)
VALUES
    ('cappuccino', 'drinks', 'Почему капучино такой мягкий', 'Что меняют молоко, пенка и пропорции эспрессо.', 'Два глотка из одной чашки могут ощущаться по-разному: сначала лёгкая пенка, затем кофе с молоком. Попробуйте дать напитку немного остыть и сделать ещё глоток.', 'На что обратить внимание', 'Сначала оцените текстуру пенки. Затем обратите внимание, насколько явно чувствуется эспрессо и как долго остаётся его послевкусие.', 'assets/images/blog-cappuccino-960w.webp', 'Чашка капучино с рисунком на пенке', 'latte-flat-white', 0, 1),
    ('latte-flat-white', 'drinks', 'Латте и флэт уайт', 'В каком напитке заметнее вкус эспрессо.', 'В обоих напитках есть эспрессо и молоко. Сравните, как ощущается кофе в первом глотке и какой вкус остаётся после него.', 'Как сравнить напитки', 'Если хочется более мягкого молочного вкуса, начните с латте. Если важно, чтобы вкус кофе отчётливее чувствовался за молоком, попробуйте флэт уайт.', 'assets/images/blog-flat-white-960w.webp', 'Кофе с молоком в керамической чашке', 'cappuccino', 10, 1),
    ('coffee-croissant', 'baking', 'Кофе к круассану', 'Как подобрать напиток к миндальной начинке.', 'Миндальный круассан можно попробовать с чёрным кофе или с капучино. Начните с небольшого кусочка и сделайте глоток.', 'Попробуйте два сочетания', 'С чёрным кофе легче заметить контраст со сладкой начинкой. С капучино попробуйте проследить, как миндаль сочетается с молочным вкусом напитка.', 'assets/images/blog-croissant-960w.webp', 'Круассан на тарелке', 'latte-flat-white', 20, 1),
    ('coffee-roasting', 'home', 'Что даёт обжарка', 'Как степень обжарки меняет вкус в чашке.', 'Возьмите два кофе разной обжарки и заварите их одним способом. Тогда проще заметить, в какой чашке вкус кажется ярче, а в какой сильнее ощущаются горчинка и послевкусие.', 'Как сравнить кофе дома', 'Используйте одинаковое количество кофе и воды. Попробуйте обе чашки сначала тёплыми, а затем после остывания и запишите, что заметили.', 'assets/images/blog-roast-960w.webp', 'Обжаренные кофейные зёрна', 'cappuccino', 30, 1);
