INSERT INTO contacts (id, city, street, short_address, map_url, map_image) VALUES
    (1, 'Санкт-Петербург', 'проспект Художников, 43/14', 'Художников 43/14',
     'https://yandex.ru/maps/2/saint-petersburg/?mode=routes&rtext=~60.053516%2C30.358852&rtt=pd',
     'assets/images/neighborhood.webp');

INSERT INTO opening_hours VALUES
    (1, '09:00', '22:00'), (2, '09:00', '22:00'), (3, '09:00', '22:00'),
    (4, '09:00', '22:00'), (5, '09:00', '22:00'), (6, '09:00', '22:00'),
    (7, '09:00', '22:00');

INSERT INTO items (id, section, category, name, image, price, position) VALUES
    (1, 'menu', 'coffee', 'Капучино', 'assets/images/cappuccino-full.webp', 260, 10),
    (2, 'menu', 'bakery', 'Миндальный круассан', 'assets/images/croissant-full.webp', 290, 20),
    (3, 'menu', 'desserts', 'Сырники', 'assets/images/syrniki-full.webp', 390, 30);

INSERT INTO menu_variants VALUES (1, 200, 260), (1, 300, 310), (1, 400, 360);
