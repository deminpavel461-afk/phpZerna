<?php

declare(strict_types=1);

function validateContacts(array $current): array
{
    $contacts = array_intersect_key($current, array_flip(['city', 'street', 'short_address', 'phone', 'map_url', 'map_image', 'landmark']));
    $errors = [];
    foreach (['city' => 'Город', 'street' => 'Адрес', 'short_address' => 'Короткий адрес'] as $key => $label) {
        $contacts[$key] = postText($key);
        if ($contacts[$key] === '' || mb_strlen($contacts[$key]) > 250 || str_contains($contacts[$key], "\n")) {
            $errors[$key] = 'Заполните поле «' . $label . '» одной строкой до 250 символов.';
        }
    }
    $contacts['landmark'] = postText('landmark');
    if (mb_strlen($contacts['landmark']) > 250 || str_contains($contacts['landmark'], "\n")) {
        $errors['landmark'] = 'Укажите ориентир одной строкой до 250 символов.';
    }
    $contacts['map_url'] = postText('map_url');
    if (strlen($contacts['map_url']) > 2000 || !filter_var($contacts['map_url'], FILTER_VALIDATE_URL)
        || !in_array(parse_url($contacts['map_url'], PHP_URL_SCHEME), ['https', 'http'], true)) {
        $errors['map_url'] = 'Укажите полную ссылку на карту, начиная с https:// или http://.';
    }
    $contacts['phone'] = postText('phone');
    $digits = preg_replace('/\D/', '', $contacts['phone']);
    if ($contacts['phone'] !== '' && (!preg_match('/^\+?[0-9][0-9 ()-]{5,24}$/D', $contacts['phone'])
        || strlen($digits) < 6 || strlen($digits) > 15)) {
        $errors['phone'] = 'Проверьте номер телефона. Допустимы цифры, пробелы, скобки, дефис и начальный плюс.';
    }
    $hours = [];
    foreach (getDayNames() as $day => $label) {
        $opens = postText('opens_' . $day);
        $closes = postText('closes_' . $day);
        $hours[$day] = ['opens' => $opens ?: null, 'closes' => $closes ?: null];
        if ($opens === '' && $closes === '') {
            continue;
        }
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $opens)
            || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $closes) || $opens === $closes) {
            $errors['opens_' . $day] = $label . '. Укажите два разных времени или оставьте оба поля пустыми.';
        }
    }
    return [$contacts, $hours, $errors];
}

function validateItem(string $section, array $current): array
{
    $item = [
        'name' => postText('name'),
        'category' => postText('category'),
        'subcategory' => $section === 'menu' ? postText('subcategory') : '',
        'description' => postText('description'),
        'price' => postText('price'),
        'position' => postText('position'),
        'image' => $current['image'],
        'visible' => (int) (postText('visible') === '1'),
        'available' => (int) (postText('available') === '1'),
    ];
    $errors = [];
    if ($item['name'] === '' || mb_strlen($item['name']) > 120 || str_contains($item['name'], "\n")) {
        $errors['name'] = 'Укажите название одной строкой до 120 символов.';
    }
    if (!isset(itemCategories($section)[$item['category']])) {
        $errors['category'] = 'Выберите категорию из списка.';
    }
    if (mb_strlen($item['subcategory']) > 80 || preg_match('/[\r\n]/', $item['subcategory'])) {
        $errors['subcategory'] = 'Укажите подкатегорию одной строкой до 80 символов.';
    }
    if (mb_strlen($item['description']) > 800) {
        $errors['description'] = 'Сократите описание до 800 символов.';
    }
    if (!preg_match('/^\d{1,7}$/D', $item['price'])) {
        $errors['price'] = 'Укажите цену целым числом от 0 до 9 999 999 ₽.';
    }
    if (!preg_match('/^\d{1,5}$/D', $item['position'])) {
        $errors['position'] = 'Укажите число от 0 до 99 999.';
    }
    $rows = [];
    $variants = [];
    if ($section === 'menu') {
        $volumes = is_array($_POST['volume'] ?? null) ? $_POST['volume'] : [];
        $prices = is_array($_POST['variant_price'] ?? null) ? $_POST['variant_price'] : [];
        if (count($volumes) !== count($prices) || count($volumes) > 12) {
            $errors['volume'] = 'Укажите до 12 вариантов объёма и цены.';
        }
        foreach (array_slice($volumes, 0, 12, true) as $index => $volume) {
            $price = $prices[$index] ?? '';
            $volume = is_string($volume) ? trim($volume) : '';
            $price = is_string($price) ? trim($price) : '';
            $rows[] = [$volume, $price];
            if ($volume === '' && $price === '') {
                continue;
            }
            if (!preg_match('/^[1-9]\d{0,3}$/D', $volume) || !preg_match('/^\d{1,7}$/D', $price)
                || isset($variants[$volume])) {
                $errors['volume'] = 'Каждый объём должен быть уникальным целым числом от 1 до 9 999 мл. Укажите цену для каждого объёма.';
            } else {
                $variants[(int) $volume] = (int) $price;
            }
        }
    }
    return [$item, $variants, $rows, $errors];
}

function parseMenuBatch(string $source, array $categories, array $subcategories): array
{
    if (strlen($source) > 200000 || !mb_check_encoding($source, 'UTF-8')) {
        return [[], ['Вставьте текст в UTF-8 размером до 200 КБ.']];
    }
    $lines = array_filter(preg_split('/\r\n|\n|\r/', $source), static fn (string $line): bool => trim($line) !== '');
    if (!$lines || count($lines) > 101) {
        return [[], ['Добавьте от 1 до 100 позиций.']];
    }
    $errors = [];
    $rows = [];
    $names = [];
    $categoryKeys = [];
    $groupKeys = [];
    foreach ($categories as $key => $label) {
        $categoryKeys[mb_strtolower($label)] = $key;
        $categoryKeys[$key] = $key;
        foreach ($subcategories[$key] ?? [] as $group) {
            $groupKeys[$key][mb_strtolower($group['name'])] = $group;
        }
    }
    foreach ($lines as $number => $line) {
        $fields = array_map('trim', str_contains($line, "\t") ? explode("\t", $line, 6) : explode('/', $line, 6));
        [$name, $categoryText, $groupText, $priceText, $description, $imageName] = $fields + ['', '', '', '', '', ''];
        if ($number === array_key_first($lines) && mb_strtolower($name) === 'название'
            && mb_strtolower($categoryText) === 'категория') {
            continue;
        }
        $lineNumber = $number + 1;
        if ($name === '' || mb_strlen($name) > 120 || mb_strlen($description) > 800) {
            $errors[] = "Строка $lineNumber. Проверьте название (до 120 символов) и описание (до 800).";
            continue;
        }
        $category = $categoryKeys[mb_strtolower($categoryText)] ?? null;
        if ($category === null) {
            $errors[] = "Строка $lineNumber. Укажите одну из категорий: " . implode(', ', $categories) . '.';
            continue;
        }
        $group = $groupKeys[$category][mb_strtolower($groupText)] ?? null;
        if ($groupText !== '-' && $group === null) {
            $errors[] = "Строка $lineNumber. Укажите существующую подкатегорию из категории «{$categories[$category]}» или поставьте дефис (-).";
            continue;
        }
        $variants = [];
        if (!preg_match('/^\d{1,7}$/D', $priceText)) {
            $parts = explode(',', $priceText);
            foreach ($parts as $part) {
                if (!preg_match('/^([1-9]\d{0,3})\s*=\s*(\d{1,7})$/D', trim($part), $match) || isset($variants[$match[1]])) {
                    break;
                }
                $variants[(int) $match[1]] = (int) $match[2];
            }
            if (count($parts) > 12 || count($variants) !== count($parts)) {
                $errors[] = "Строка $lineNumber. Укажите цену целым числом или объёмы и цены в формате 200=150, 300=190.";
                continue;
            }
            ksort($variants);
        }
        $key = $category . ':' . ($group['id'] ?? 0) . ':' . mb_strtolower($name);
        if (isset($names[$key])) {
            $errors[] = "Строка $lineNumber. Такое название уже есть в строке {$names[$key]}.";
            continue;
        }
        $names[$key] = $lineNumber;
        $rows[] = [
            'name' => $name, 'description' => $description, 'variants' => $variants, 'imageName' => $imageName,
            'price' => $variants ? reset($variants) : (int) $priceText,
            'category' => $category, 'subcategory' => $groupText === '-' ? '' : $group['name'],
            'group' => $groupText === '-' ? 0 : $group['id'], 'line' => $lineNumber,
        ];
    }
    if (count($rows) > 100 || (!$rows && !$errors)) {
        $errors[] = 'Добавьте от 1 до 100 позиций.';
    }
    return [$rows, $errors];
}

function matchMenuBatchImages(array $rows, array $files): array
{
    $byStem = [];
    foreach ($files as $file) {
        $byStem[mb_strtolower(trim(pathinfo($file['name'], PATHINFO_FILENAME)))][] = $file;
    }
    $messages = [];
    foreach ($rows as &$row) {
        $name = $row['imageName'];
        if ($name !== '') {
            $row['photo'] = $files[mb_strtolower($name)] ?? null;
            if ($row['photo'] === null) $messages[] = "Строка {$row['line']}. Файл «$name» не загружен.";
            continue;
        }
        $matches = $byStem[mb_strtolower($row['name'])] ?? [];
        $row['photo'] = $matches[0] ?? null;
        if (count($matches) > 1) $messages[] = "Строка {$row['line']}. Найдено несколько фото. Укажите полное имя файла в шестом поле.";
    }
    unset($row);
    return [$rows, $messages];
}
