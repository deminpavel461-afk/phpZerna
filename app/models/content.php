<?php

declare(strict_types=1);

function itemCategories(string $section): array
{
    return $section === 'menu'
        ? ['coffee' => 'Кофе', 'bakery' => 'Выпечка', 'desserts' => 'Десерты']
        : ['beans' => 'Кофе в пачках', 'cups' => 'Чашки', 'thermoses' => 'Термосы', 'other' => 'Аксессуары'];
}

function getDayNames(): array
{
    return [1 => 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота', 'Воскресенье'];
}

function getContacts(PDO $database): array
{
    return $database->query('SELECT * FROM contacts WHERE id = 1')->fetch();
}

function getOpeningHours(PDO $database): array
{
    return $database->query('SELECT day, opens, closes FROM opening_hours ORDER BY day')->fetchAll(PDO::FETCH_UNIQUE);
}

function saveContacts(PDO $database, array $contacts, array $hours, int $revision): bool
{
    $database->beginTransaction();
    try {
        $statement = $database->prepare('UPDATE contacts SET city = :city, street = :street, short_address = :short_address,
            phone = :phone, map_url = :map_url, map_image = :map_image, landmark = :landmark, revision = revision + 1
            WHERE id = 1 AND revision = :revision');
        $statement->execute($contacts + ['revision' => $revision]);
        if ($statement->rowCount() === 0) {
            $database->rollBack();
            return false;
        }
        $statement = $database->prepare('UPDATE opening_hours SET opens = ?, closes = ? WHERE day = ?');
        foreach ($hours as $day => $schedule) {
            $statement->execute([$schedule['opens'], $schedule['closes'], $day]);
        }
        $database->commit();
        return true;
    } catch (Throwable $error) {
        $database->rollBack();
        throw $error;
    }
}

function getItems(PDO $database, string $section, bool $public = false): array
{
    $sql = "SELECT items.*, COALESCE(menu_subcategories.name, '') AS subcategory FROM items
        LEFT JOIN menu_subcategories ON menu_subcategories.id = items.subcategory_id WHERE section = :section";
    if ($public) {
        $sql .= ' AND visible = 1';
    }
    $statement = $database->prepare($sql . ' ORDER BY items.position, items.id');
    $statement->execute(['section' => $section]);
    return $statement->fetchAll();
}

function getItem(PDO $database, string $section, int $id): array|false
{
    $statement = $database->prepare("SELECT items.*, COALESCE(menu_subcategories.name, '') AS subcategory FROM items
        LEFT JOIN menu_subcategories ON menu_subcategories.id = items.subcategory_id WHERE section = ? AND items.id = ?");
    $statement->execute([$section, $id]);
    return $statement->fetch();
}

function getMenuSubcategories(PDO $database): array
{
    $subcategories = [];
    foreach ($database->query('SELECT id, category, name, position FROM menu_subcategories ORDER BY position, id') as $row) {
        $subcategories[$row['category']][$row['id']] = $row;
    }
    return $subcategories;
}

function saveMenuSubcategory(PDO $database, string $category, int $id, string $name, int $position): bool
{
    $key = mb_strtolower($name, 'UTF-8');
    if ($id) {
        $statement = $database->prepare('UPDATE OR IGNORE menu_subcategories SET name = ?, name_key = ?, position = ?
            WHERE category = ? AND id = ?');
        $statement->execute([$name, $key, $position, $category, $id]);
    } else {
        $statement = $database->prepare('INSERT OR IGNORE INTO menu_subcategories (category, name, name_key, position) VALUES (?, ?, ?, ?)');
        $statement->execute([$category, $name, $key, $position]);
    }
    return $statement->rowCount() === 1;
}

function groupMenuItems(array $items, array $subcategories, string $category): array
{
    $groups = $subcategories[$category] ?? [];
    $groups[0] = ['name' => '', 'id' => 0];
    foreach ($items as $item) {
        if ($item['category'] === $category) {
            $groups[$item['subcategory_id'] ?? 0]['items'][] = $item;
        }
    }
    return $groups;
}

function saveMenuItemOrder(PDO $database, string $category, int $group, array $previous, array $order): bool
{
    $database->exec('BEGIN IMMEDIATE');
    try {
        $statement = $database->prepare("SELECT id FROM items WHERE section = 'menu' AND category = ?
            AND COALESCE(subcategory_id, 0) = ? ORDER BY position, id");
        $statement->bindValue(1, $category);
        $statement->bindValue(2, $group, PDO::PARAM_INT);
        $statement->execute();
        $current = array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
        $statement->closeCursor();
        $expected = $previous;
        $requested = $order;
        sort($expected);
        sort($requested);
        if ($current !== $previous || $expected !== $requested) {
            $database->exec('ROLLBACK');
            return false;
        }
        $statement = $database->prepare('UPDATE items SET position = ?, revision = revision + 1 WHERE id = ? AND position <> ?');
        foreach ($order as $index => $id) {
            $position = $index + 1;
            $statement->execute([$position, $id, $position]);
        }
        $database->exec('COMMIT');
        return true;
    } catch (Throwable $error) {
        $database->exec('ROLLBACK');
        throw $error;
    }
}

function deleteMenuItems(PDO $database, string $category, array $selection): bool
{
    $categories = itemCategories('menu');
    $database->exec('BEGIN IMMEDIATE');
    $images = [];
    try {
        $delete = $database->prepare("DELETE FROM items WHERE section = 'menu' AND id = ? AND revision = ?");
        foreach ($selection as $id => $revision) {
            $item = getItem($database, 'menu', $id);
            if (!$item || (isset($categories[$item['category']]) ? $item['category'] : 'uncategorized') !== $category) {
                $database->exec('ROLLBACK');
                return false;
            }
            $delete->execute([$id, $revision]);
            if ($delete->rowCount() !== 1) {
                $database->exec('ROLLBACK');
                return false;
            }
            if ($item['image'] !== '') {
                $images[$item['image']] = true;
            }
        }
        $database->exec('COMMIT');
    } catch (Throwable $error) {
        $database->exec('ROLLBACK');
        throw $error;
    }

    if ($images) {
        try {
            $inUse = $database->prepare('SELECT 1 FROM items WHERE image = ? UNION ALL SELECT 1 FROM contacts WHERE map_image = ? LIMIT 1');
            foreach (array_keys($images) as $image) {
                $inUse->execute([$image, $image]);
                if ($inUse->fetchColumn() === false) {
                    removeUploadedImage($image);
                }
                $inUse->closeCursor();
            }
        } catch (Throwable $error) {
            error_log((string) $error);
        }
    }
    return true;
}

function assignMenuItemCategory(PDO $database, int $id, int $revision, string $category): bool
{
    $known = array_keys(itemCategories('menu'));
    $placeholders = implode(',', array_fill(0, count($known), '?'));
    $statement = $database->prepare("UPDATE items SET category = ?, subcategory_id = NULL,
        position = (SELECT MIN(99999, COALESCE(MAX(position), 0) + 1) FROM items
            WHERE section = 'menu' AND category = ? AND subcategory_id IS NULL), revision = revision + 1
        WHERE section = 'menu' AND id = ? AND revision = ? AND category NOT IN ($placeholders)");
    $statement->execute([$category, $category, $id, $revision, ...$known]);
    return $statement->rowCount() === 1;
}

function getVariants(PDO $database): array
{
    $variants = [];
    foreach ($database->query('SELECT item_id, volume, price FROM menu_variants ORDER BY volume') as $row) {
        $variants[$row['item_id']][$row['volume']] = $row['price'];
    }
    return $variants;
}

function saveItem(PDO $database, string $section, int $id, array $item, array $variants, int $revision): ?int
{
    $ownsTransaction = !$database->inTransaction();
    if ($ownsTransaction) {
        $database->beginTransaction();
    }
    try {
        $item['section'] = $section;
        $item['subcategory_id'] = null;
        if ($section === 'menu' && $item['subcategory'] !== '') {
            saveMenuSubcategory($database, $item['category'], 0, $item['subcategory'], 100);
            $lookup = $database->prepare('SELECT id FROM menu_subcategories WHERE category = ? AND name_key = ?');
            $lookup->execute([$item['category'], mb_strtolower($item['subcategory'], 'UTF-8')]);
            $item['subcategory_id'] = (int) $lookup->fetchColumn();
        }
        unset($item['subcategory']);
        if ($id) {
            $item['id'] = $id;
            $statement = $database->prepare('UPDATE items SET category = :category, subcategory_id = :subcategory_id, name = :name,
                description = :description, image = :image, price = :price, position = :position,
                visible = :visible, available = :available, revision = revision + 1
                WHERE section = :section AND id = :id AND revision = :revision');
            $statement->execute($item + ['revision' => $revision]);
            if ($statement->rowCount() === 0) {
                if ($ownsTransaction) {
                    $database->rollBack();
                }
                return null;
            }
            $database->prepare('DELETE FROM menu_variants WHERE item_id = ?')->execute([$id]);
        } else {
            $statement = $database->prepare('INSERT INTO items
                (section, category, subcategory_id, name, description, image, price, position, visible, available)
                VALUES (:section, :category, :subcategory_id, :name, :description, :image, :price, :position, :visible, :available)');
            $statement->execute($item);
            $id = (int) $database->lastInsertId();
        }
        $statement = $database->prepare('INSERT INTO menu_variants (item_id, volume, price) VALUES (?, ?, ?)');
        foreach ($variants as $volume => $price) {
            $statement->execute([$id, $volume, $price]);
        }
        if ($ownsTransaction) {
            $database->commit();
        }
        return $id;
    } catch (Throwable $error) {
        if ($ownsTransaction) {
            $database->rollBack();
        }
        throw $error;
    }
}

function getMenuBatchDestination(PDO $database, string $category, int $group): array
{
    $statement = $database->prepare("SELECT name, position FROM items WHERE section = 'menu' AND category = ? AND subcategory_id IS ?");
    $statement->bindValue(1, $category);
    $statement->bindValue(2, $group ?: null, $group ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $statement->execute();
    return $statement->fetchAll();
}

function inspectMenuBatchDestinations(PDO $database, array $rows): array
{
    $destinations = [];
    $messages = [];
    $groups = getMenuSubcategories($database);
    foreach ($rows as $row) {
        $key = $row['category'] . ':' . $row['group'];
        if ($row['group'] && ($groups[$row['category']][$row['group']]['name'] ?? null) !== $row['subcategory']) {
            $messages[] = "Строка {$row['line']}. Подкатегория изменилась. Проверьте название.";
            continue;
        }
        if (!isset($destinations[$key])) {
            $existing = getMenuBatchDestination($database, $row['category'], $row['group']);
            $destinations[$key] = [
                'position' => $existing ? max(array_column($existing, 'position')) : 0,
                'names' => array_fill_keys(array_map('mb_strtolower', array_column($existing, 'name')), true),
            ];
        }
        if (isset($destinations[$key]['names'][mb_strtolower($row['name'])])) {
            $messages[] = "Строка {$row['line']}. «{$row['name']}» уже есть в этой группе.";
        }
    }
    return [$destinations, $messages];
}

function saveMenuBatch(PDO $database, array $rows, bool $visible): array
{
    $copiedImages = [];
    $database->beginTransaction();
    try {
        [$destinations, $messages] = inspectMenuBatchDestinations($database, $rows);
        if ($messages) {
            $database->rollBack();
            return $messages;
        }
        foreach ($rows as $row) {
            $key = $row['category'] . ':' . $row['group'];
            $variants = $row['variants'];
            $image = '';
            if ($row['photo'] !== null) {
                $image = copyMenuBatchImage($row['photo']['path']);
                $copiedImages[] = $image;
            }
            unset($row['variants'], $row['group'], $row['line'], $row['imageName'], $row['photo']);
            $position = min($destinations[$key]['position'] + 1, 99999);
            $destinations[$key]['position'] = $position;
            saveItem($database, 'menu', 0, $row + [
                'position' => $position,
                'image' => $image, 'visible' => (int) $visible, 'available' => 1,
            ], $variants, 0);
        }
        $database->commit();
        return [];
    } catch (Throwable $error) {
        $database->rollBack();
        foreach ($copiedImages as $image) removeUploadedImage($image);
        throw $error;
    }
}
