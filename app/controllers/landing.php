<?php

declare(strict_types=1);

function describeOpeningHours(array $hours): string
{
    $days = [1 => 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
    $format = static function (array $entry): string {
        if ($entry['opens'] === null) {
            return 'выходной';
        }
        return $entry['opens'] . '–' . $entry['closes'] . ($entry['closes'] < $entry['opens'] ? ' следующего дня' : '');
    };
    if (count(array_unique(array_map($format, $hours))) === 1) {
        $schedule = $format(reset($hours));
        return $schedule === 'выходной' ? 'Закрыто' : 'Ежедневно ' . $schedule;
    }
    $groups = [];
    foreach ($hours as $day => $entry) {
        $schedule = $format($entry);
        $last = array_key_last($groups);
        if ($last !== null && $groups[$last]['schedule'] === $schedule) {
            $groups[$last]['last'] = $day;
        } else {
            $groups[] = ['first' => $day, 'last' => $day, 'schedule' => $schedule];
        }
    }
    $parts = [];
    foreach ($groups as $group) {
        $label = $days[$group['first']];
        if ($group['first'] !== $group['last']) {
            $label .= '–' . $days[$group['last']];
        }
        $parts[] = $label . ' ' . $group['schedule'];
    }
    return implode(', ', $parts);
}

function preparePublicImage(string $source): array
{
    if ($source === '') {
        return [];
    }
    if (str_starts_with($source, 'media/')) {
        $root = storagePath() . '/';
        $small = substr($source, 0, -5) . '-small.webp';
    } else {
        $root = dirname(__DIR__, 2) . '/';
        $small = substr($source, 0, -5) . (str_contains($source, 'neighborhood') ? '-739w.webp' : '-380w.webp');
    }
    $fullSize = is_file($root . $source) ? getimagesize($root . $source) : false;
    if (!$fullSize) {
        return [];
    }
    $image = ['src' => '/' . $source, 'width' => $fullSize[0], 'height' => $fullSize[1], 'srcset' => ''];
    $smallSize = is_file($root . $small) ? getimagesize($root . $small) : false;
    if ($smallSize && $smallSize[0] < $fullSize[0]) {
        $image['src'] = '/' . $small;
        $image['srcset'] = '/' . $small . ' ' . $smallSize[0] . 'w, /' . $source . ' ' . $fullSize[0] . 'w';
    }
    return $image;
}

function showLanding(PDO $database, ?string $editorCsrf = null, array $bookingForm = []): void
{
    $database->beginTransaction();
    $contacts = getContacts($database);
    $hours = describeOpeningHours(getOpeningHours($database));
    $menu = getItems($database, 'menu', true);
    $subcategories = getMenuSubcategories($database);
    $catalog = getItems($database, 'catalog', true);
    $variants = getVariants($database);
    $copy = getLandingCopy($database);
    $bookingEnabled = $editorCsrf === null && mailEnabled(getMailSettings($database));
    $database->commit();
    $address = $contacts['city'] . ', ' . $contacts['street'];
    $description = 'Кофейня «Зерна». Кофе и выпечка. ' . $address . '. ' . $hours . '.';
    $phone = $contacts['phone'];
    $phoneHref = 'tel:' . preg_replace('/[^+\d]/', '', $phone);
    $mapImage = preparePublicImage($contacts['map_image']);
    $items = [];
    foreach (array_merge($menu, $catalog) as $item) {
        $item['variants'] = $variants[$item['id']] ?? [];
        $item['display_price'] = $item['variants'] ? reset($item['variants']) : $item['price'];
        $item['photo'] = preparePublicImage($item['image']);
        $items[$item['section']][] = $item;
    }
    $menuCategories = itemCategories('menu');
    $menuGroups = [];
    foreach ($menuCategories as $category => $label) {
        $groups = array_filter(
            groupMenuItems($items['menu'] ?? [], $subcategories, $category),
            static fn (array $group): bool => !empty($group['items']),
        );
        if ($groups) {
            $menuGroups[$category] = $groups;
        }
    }
    $editor = $editorCsrf !== null;
    $privacyUrl = getenv('ZERNA_PRIVACY_URL') ?: '';
    if (!preg_match('~^/(?!/)[a-zA-Z0-9/_.-]+$~D', $privacyUrl)
        && !(filter_var($privacyUrl, FILTER_VALIDATE_URL) && str_starts_with($privacyUrl, 'https://'))) {
        $privacyUrl = '/privacy';
    }
    if (!$editor) {
        header('Cache-Control: ' . ($bookingForm ? 'no-store' : 'no-cache'));
    }
    $fields = require dirname(__DIR__) . '/landing-copy.php';
    $landingText = static function (string $key) use ($copy, $fields, $editor): string {
        $field = $fields[$key];
        $text = escape($copy['overrides'][$key] ?? $field['default']);
        if (!$editor) {
            return $text;
        }
        return '<span data-landing-text="' . escape($key) . '" data-default="' . escape($field['default'])
            . '" data-limit="' . escape($field['limit']) . '" data-label="' . escape($field['label']) . '">' . $text . '</span>';
    };
    render('landing', compact('contacts', 'hours', 'address', 'description', 'phone', 'phoneHref', 'mapImage') + [
        'landingStyles' => versionedStylesheetImports('/assets/css/main.css'),
        'menuGroups' => $menuGroups, 'catalogItems' => $items['catalog'] ?? [],
        'menuCategories' => $menuCategories, 'catalogCategories' => itemCategories('catalog'),
        'landingText' => $landingText, 'editor' => $editor, 'editorCsrf' => $editorCsrf, 'editorRevision' => $copy['revision'],
        'privacyUrl' => $privacyUrl, 'deliveryFee' => ORDER_DELIVERY_FEE,
        'bookingEnabled' => $bookingEnabled,
        'bookingReceived' => !$editor && ($_GET['booking'] ?? null) === 'received',
        'bookingForm' => $bookingForm + ['key' => bin2hex(random_bytes(16)), 'values' => [], 'errors' => []],
    ]);
}

function showLlms(PDO $database): void
{
    $database->beginTransaction();
    $contacts = getContacts($database);
    $hours = describeOpeningHours(getOpeningHours($database));
    $hasCatalog = (bool) getItems($database, 'catalog', true);
    $database->commit();
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: no-cache');
    render('llms', compact('contacts', 'hours', 'hasCatalog'));
}
