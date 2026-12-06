<?php

declare(strict_types=1);

function startAdminSession(): void
{
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    session_start([
        'use_strict_mode' => true,
        'use_only_cookies' => true,
        'cookie_path' => '/admin',
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || getenv('ZERNA_HTTPS') === '1',
    ]);
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function showAdmin(PDO $database, string $page, string $title, array $data = []): void
{
    $notice = $_SESSION['notice'] ?? '';
    unset($_SESSION['notice']);
    $recovery = $data['recovery'] ?? false;
    $signedIn = isset($data['section']);
    $navigation = $recovery
        ? ['migrations' => 'Обновления базы', 'backups' => 'Резервные копии']
        : ['orders' => 'Заказы', 'menu' => 'Меню', 'contacts' => 'Контакты и график', 'landing' => 'Тексты лендинга', 'reviews' => 'Отзывы', 'blog' => 'Блог',
            'mail' => 'Почта', 'migrations' => 'Обновления базы', 'backups' => 'Резервные копии', 'password' => 'Пароль'];
    $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/admin', PHP_URL_PATH) ?: '/admin';
    render('admin/layout', $data + [
        'navigation' => $navigation,
        'migrationBanner' => $signedIn && !$recovery ? migrationBanner($database, $currentPath) : null,
        'page' => $page, 'title' => $title, 'notice' => $notice, 'csrf' => $_SESSION['csrf'], 'errors' => [],
        'newOrderCount' => $signedIn && !$recovery ? countNewOrders($database) : 0,
    ]);
}

function handleAdmin(PDO $database, string $path, string $method, array $migrationState): void
{
    startAdminSession();
    $recovery = !$migrationState['ready'];
    $defaultPath = $recovery ? '/admin/migrations' : '/admin/menu';
    $hash = !$recovery || migrationTableExists($database, 'admin_account') ? getAdminHash($database) : '';
    $authorized = $hash !== '' && hash_equals(hash('sha256', $hash), $_SESSION['admin'] ?? '')
        && time() - ($_SESSION['last_active'] ?? 0) < 3600;
    if ($method === 'POST' && !hash_equals($_SESSION['csrf'], postText('csrf'))) {
        if ($path === '/admin/landing') {
            landingEditorResponse(403, ['error' => 'session']);
            return;
        }
        http_response_code(403);
        showAdmin($database, 'error', 'Обновите страницу', ['recovery' => $recovery, 'message' => 'Срок действия формы истёк. Откройте панель и повторите действие.']);
        return;
    }
    if (!$authorized) {
        $expired = isset($_SESSION['admin']);
        unset($_SESSION['admin'], $_SESSION['last_active']);
        if ($path === '/admin/landing' && $method === 'POST') {
            landingEditorResponse(401, ['error' => 'session']);
            return;
        }
        $errors = [];
        if ($method === 'POST' && $path === '/admin') {
            $client = requestClientKey();
            $password = $_POST['password'] ?? null;
            $allowed = $recovery ? reserveRecoveryLoginAttempt($client, time()) : reserveLoginAttempt($database, $client, time());
            if (!$allowed) {
                http_response_code(429);
                $errors['password'] = 'Слишком много попыток. Повторите вход через 15 минут.';
            } elseif ($hash !== '' && is_string($password) && password_verify($password, $hash)) {
                if (!$recovery) {
                    resetLoginAttempts($database, $client);
                }
                session_regenerate_id(true);
                $_SESSION = ['admin' => hash('sha256', $hash), 'last_active' => time(), 'csrf' => bin2hex(random_bytes(32))];
                redirect($defaultPath);
            } else {
                $errors['password'] = 'Проверьте пароль и попробуйте снова.';
            }
        }
        showAdmin($database, 'login', 'Вход в админ-панель', [
            'errors' => $errors, 'recovery' => $recovery,
            'notice' => $expired ? 'Сеанс завершился. Войдите снова, чтобы продолжить.'
                : ($recovery ? 'База не обновлена. После входа откроется журнал обновлений.' : ''),
        ]);
        return;
    }
    $_SESSION['last_active'] = time();
    if ($path === '/admin') {
        redirect($defaultPath);
    }
    if ($path === '/admin/logout' && $method === 'POST') {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        unset($cookie['lifetime']);
        setcookie(session_name(), '', ['expires' => time() - 3600] + $cookie);
        session_destroy();
        redirect('/admin');
    }
    if ($path === '/admin/migrations' && $method === 'GET') {
        showMigrationJournal($database, $migrationState);
        return;
    }
    if ($path === '/admin/backups' && $method === 'GET') {
        showAdminDatabaseBackups($database, $migrationState);
        return;
    }
    if ($path === '/admin/backups/download' && $method === 'GET') {
        downloadAdminDatabaseBackup($_SERVER['REQUEST_METHOD'] ?? $method);
        return;
    }
    if ($path === '/admin/migrations/retry' && $method === 'POST') {
        unset($database);
        retryAdminDatabaseMigration();
        return;
    }
    if ($path === '/admin/backups/restore' && $method === 'POST') {
        unset($database);
        restoreAdminDatabaseBackup();
        return;
    }
    if ($recovery) {
        http_response_code(503);
        if ($path === '/admin/landing' && $method === 'POST') {
            landingEditorResponse(503, ['error' => 'setup']);
            return;
        }
        showAdmin($database, 'database-error', 'База не обновлена', ['recovery' => true, 'section' => 'recovery']);
        return;
    }
    if ($path === '/admin/migrations/read' && $method === 'POST') {
        acknowledgeMigrationBanner($database);
        return;
    }
    if ($path === '/admin/blog/reorder') {
        if ($method === 'POST') {
            reorderAdminBlog($database);
        } else {
            header('Allow: POST');
            http_response_code(405);
        }
        return;
    }
    if ($path === '/admin/blog' || preg_match('~^/admin/blog/(new|[1-9][0-9]*)(?:/preview)?$~D', $path)) {
        handleAdminBlog($database, $path, $method);
        return;
    }
    if ($path === '/admin/reviews') {
        if ($method === 'GET') {
            showAdmin($database, 'reviews', 'Отзывы', ['section' => 'reviews', 'reviews' => getReviews($database)]);
        } else {
            header('Allow: GET, HEAD');
            http_response_code(405);
        }
        return;
    }
    if (preg_match('~^/admin/reviews/(new|[1-9][0-9]*)$~D', $path, $matches)) {
        $id = $matches[1] === 'new' ? null : (filter_var($matches[1], FILTER_VALIDATE_INT) ?: 0);
        editAdminReview($database, $id, $method);
        return;
    }
    if ($path === '/admin/contacts') {
        editContacts($database, $method);
        return;
    }
    if ($path === '/admin/password') {
        editAdminPassword($database, $method, $hash);
        return;
    }
    if ($path === '/admin/mail') {
        editMailSettings($database, $method);
        return;
    }
    if ($path === '/admin/orders') {
        if ($method !== 'GET') {
            header('Allow: GET, HEAD');
            http_response_code(405);
        } else {
            showAdminOrders($database);
        }
        return;
    }
    if (preg_match('~^/admin/orders/([1-9][0-9]*)$~D', $path, $matches)) {
        showAdminOrder($database, filter_var($matches[1], FILTER_VALIDATE_INT) ?: 0, $method);
        return;
    }
    if ($path === '/admin/landing') {
        if ($method === 'POST') {
            saveLandingEditor($database);
        } else {
            showLanding($database, $_SESSION['csrf'], editorMigrationBanner: migrationBanner($database, '/admin/landing'));
        }
        return;
    }
    if (in_array($path, ['/admin/menu/reorder', '/admin/menu/delete', '/admin/menu/move'], true)) {
        if ($method !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            return;
        }
        match ($path) {
            '/admin/menu/delete' => deleteSelectedMenuItems($database),
            '/admin/menu/move' => moveUncategorizedMenuItem($database),
            default => reorderMenuItems($database),
        };
        return;
    }
    if ($path === '/admin/menu/import') {
        importMenuBatch($database, $method);
        return;
    }
    if ($method === 'GET' && preg_match('~^/admin/menu/import/photo/([a-f0-9]{32})$~D', $path, $matches)) {
        $staged = 'batch-media/' . $matches[1] . '.webp';
        $thumb = storagePath() . '/batch-media/' . $matches[1] . '-small.webp';
        if (in_array($staged, array_column($_SESSION['menu_batch_images'] ?? [], 'path'), true) && is_file($thumb)) {
            header('Content-Type: image/webp');
            header('X-Content-Type-Options: nosniff');
            readfile($thumb);
        } else {
            http_response_code(404);
        }
        return;
    }
    if (preg_match('~^/admin/menu/subcategories/(new|[1-9][0-9]*)$~D', $path, $matches)) {
        editMenuSubcategory($database, $matches[1] === 'new' ? 0 : (int) $matches[1], $method);
        return;
    }
    if (preg_match('~^/admin/(menu|catalog)(?:/(new|[1-9][0-9]*))?$~D', $path, $matches)) {
        $section = $matches[1];
        $item = $matches[2] ?? null;
        $categories = itemCategories($section);
        $requestedCategory = $_GET['category'] ?? null;
        $selectedCategory = $section === 'menu' && is_string($requestedCategory) && isset($categories[$requestedCategory])
            ? $requestedCategory : null;
        if ($item === null && $method === 'GET') {
            if ($section === 'menu') {
                showAdminMenu($database, $categories, $selectedCategory);
            } else {
                showAdmin($database, 'items', 'Каталог товаров', [
                    'section' => $section, 'items' => getItems($database, $section),
                    'variants' => getVariants($database), 'categories' => $categories,
                ]);
            }
            return;
        }
        if ($item !== null) {
            if ($section === 'menu' && $requestedCategory === 'uncategorized' && $item !== 'new') {
                $selectedCategory = 'uncategorized';
            }
            editItem($database, $section, $item === 'new' ? 0 : (int) $item, $method, $categories, $selectedCategory);
            return;
        }
    }
    http_response_code(404);
    showAdmin($database, 'error', 'Страница не найдена', ['message' => 'Вернитесь к списку разделов.']);
}

function adminMenuQuery(string $category, ?int $group = null, string $search = ''): string
{
    $params = ['category' => $category];
    if ($group !== null) {
        $params['group'] = $group;
    }
    if ($search !== '') {
        $params['q'] = $search;
    }
    return '?' . http_build_query($params);
}

function showAdminMenu(PDO $database, array $categories, ?string $category): void
{
    $items = getItems($database, 'menu');
    $uncategorized = array_filter($items, static fn (array $row): bool => !isset($categories[$row['category']]));
    if ($uncategorized && ($_GET['category'] ?? null) === 'uncategorized') {
        $category = 'uncategorized';
    }
    $category ??= array_key_first($categories);
    $subcategories = getMenuSubcategories($database);
    $groups = $category === 'uncategorized'
        ? [0 => ['id' => 0, 'name' => 'Без категории', 'items' => $uncategorized]]
        : groupMenuItems($items, $subcategories, $category);
    if ($category !== 'uncategorized') {
        if (count($groups) > 1 && empty($groups[0]['items'])) {
            unset($groups[0]);
        } else {
            $groups[0]['name'] = 'Без подкатегории';
        }
    }

    $search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 120) : '';
    $requestedGroup = filter_var($_GET['group'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $groupId = $requestedGroup !== false && isset($groups[$requestedGroup]) ? $requestedGroup : array_key_first($groups);
    $menuQuery = adminMenuQuery($category, $groupId);
    if (($_GET['category'] ?? null) !== $category || $requestedGroup !== $groupId) {
        redirect('/admin/menu' . adminMenuQuery($category, $groupId, $search));
    }

    $rows = $groups[$groupId]['items'] ?? [];
    if ($search !== '') {
        $rows = array_filter($rows, static fn (array $row): bool => mb_stripos($row['name'], $search) !== false);
    }
    foreach ($rows as &$row) {
        $row['photo'] = preparePublicImage($row['image']);
    }
    unset($row);
    $categoryCounts = array_count_values(array_column($items, 'category'));
    $categoryLinks = [];
    foreach (array_keys($categories) as $key) {
        $categoryLinks[$key] = '/admin/menu' . adminMenuQuery($key);
    }
    $groupLinks = [];
    foreach (array_keys($groups) as $id) {
        $groupLinks[$id] = '/admin/menu' . adminMenuQuery($category, $id);
    }
    showAdmin($database, 'menu', 'Меню', [
        'section' => 'menu', 'categories' => $categories, 'selectedCategory' => $category,
        'categoryName' => $categories[$category] ?? 'Без категории', 'categoryCounts' => $categoryCounts,
        'categoryLinks' => $categoryLinks, 'groupLinks' => $groupLinks,
        'categoriesWithGroups' => array_keys(array_filter($subcategories)),
        'uncategorizedCount' => count($uncategorized), 'groups' => $groups, 'group' => $groups[$groupId],
        'items' => $rows, 'variants' => getVariants($database), 'search' => $search, 'menuQuery' => $menuQuery,
    ]);
}

function importMenuBatch(PDO $database, string $method): void
{
    $categories = itemCategories('menu');
    $requested = $_GET['category'] ?? '';
    $category = is_string($requested) && isset($categories[$requested]) ? $requested : array_key_first($categories);
    $source = $method === 'POST' && is_string($_POST['source'] ?? null) ? $_POST['source'] : '';
    $source = str_replace(["\r\n", "\r"], "\n", $source);
    $visible = $method === 'POST' && postText('visible') === '1';
    $rows = [];
    $messages = [];
    $files = $_SESSION['menu_batch_images'] ?? [];
    $group = filter_var($_GET['group'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $listUrl = '/admin/menu' . adminMenuQuery($category, $group === false ? null : $group);
    if ($method === 'POST') {
        $intent = postText('intent');
        try {
            $uploaded = $intent === 'clear' ? [] : stageMenuBatchImages($_FILES['photos'] ?? []);
            if ($uploaded || $intent === 'clear') {
                foreach ($files as $file) removeUploadedImage($file['path']);
                $files = $uploaded;
                $_SESSION['menu_batch_images'] = $files;
                unset($_SESSION['menu_batch_preview']);
            }
        } catch (InvalidArgumentException $error) {
            $messages[] = $error->getMessage();
        } catch (RuntimeException $error) {
            error_log((string) $error);
            $messages[] = 'Не удалось подготовить фотографии. Попробуйте загрузить их ещё раз.';
        }
        if ($intent !== 'clear') {
            [$rows, $rowMessages] = parseMenuBatch($source, $categories, getMenuSubcategories($database));
            [$rows, $photoMessages] = matchMenuBatchImages($rows, $files);
            $messages = array_merge($messages, $rowMessages, $photoMessages);
        }
        if (!$messages && $intent !== 'clear') {
            $signature = hash('sha256', serialize([$visible, $source, $rows]));
            if ($intent === 'save') {
                if (!hash_equals($_SESSION['menu_batch_preview'] ?? '', $signature)) {
                    $messages[] = 'Данные изменились. Проверьте список перед сохранением.';
                } else {
                    try {
                        $messages = saveMenuBatch($database, $rows, $visible);
                    } catch (RuntimeException $error) {
                        error_log((string) $error);
                        $messages[] = 'Не удалось сохранить пакет. Попробуйте ещё раз.';
                    }
                    if (!$messages) {
                        foreach ($files as $file) removeUploadedImage($file['path']);
                        unset($_SESSION['menu_batch_preview'], $_SESSION['menu_batch_images']);
                        $_SESSION['notice'] = 'Пакет позиций добавлен.';
                        redirect($listUrl);
                    }
                }
            } else {
                [, $messages] = inspectMenuBatchDestinations($database, $rows);
                if (!$messages) {
                    $_SESSION['menu_batch_preview'] = $signature;
                }
            }
        }
        if ($messages) {
            http_response_code(422);
        }
    }
    showAdmin($database, 'menu-import', 'Пакетное добавление позиций', [
        'section' => 'menu', 'categories' => $categories, 'files' => $files,
        'source' => $source, 'visible' => $visible, 'listUrl' => $listUrl,
        'preview' => $messages ? [] : $rows, 'messages' => $messages,
    ]);
}

function reorderMenuItems(PDO $database): void
{
    header('Content-Type: application/json; charset=UTF-8');
    $category = postText('category');
    $group = filter_var(postText('group'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $previous = filter_var_array(explode(',', postText('previous')), FILTER_VALIDATE_INT);
    $order = filter_var_array(explode(',', postText('order')), FILTER_VALIDATE_INT);
    if (!isset(itemCategories('menu')[$category]) || $group === false || count($order) < 2 || count($order) > 99999
        || in_array(false, $order, true) || in_array(false, $previous, true)) {
        http_response_code(422);
        echo '{"success":false}';
        return;
    }
    if (!saveMenuItemOrder($database, $category, $group, $previous, $order)) {
        http_response_code(409);
        echo '{"success":false}';
        return;
    }
    echo '{"success":true}';
}

function deleteSelectedMenuItems(PDO $database): void
{
    $category = postText('category');
    $categories = itemCategories('menu');
    $selection = [];
    foreach (explode(',', postText('items')) as $entry) {
        $parts = explode(':', $entry);
        $values = array_map(static fn (string $part) => filter_var($part, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), $parts);
        if (count($values) !== 2 || in_array(false, $values, true) || isset($selection[$values[0]])) {
            menuMutationResponse(422);
            return;
        }
        $selection[$values[0]] = $values[1];
    }
    if ($category !== 'uncategorized' && !isset($categories[$category])) {
        menuMutationResponse(422);
        return;
    }
    if (!deleteMenuItems($database, $category, $selection)) {
        menuMutationResponse(409);
        return;
    }
    $_SESSION['notice'] = 'Удалено позиций: ' . count($selection) . '.';
    menuMutationResponse(200);
}

function moveUncategorizedMenuItem(PDO $database): void
{
    $category = postText('category');
    $id = filter_var(postText('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $revision = filter_var(postText('revision'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!isset(itemCategories('menu')[$category]) || $id === false || $revision === false) {
        menuMutationResponse(422);
        return;
    }
    if (!assignMenuItemCategory($database, $id, $revision, $category)) {
        menuMutationResponse(409);
        return;
    }
    $_SESSION['notice'] = 'Позиция перемещена в категорию «' . itemCategories('menu')[$category] . '».';
    menuMutationResponse(200);
}

function menuMutationResponse(int $status): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => $status === 200]);
}

function editMenuSubcategory(PDO $database, int $id, string $method): void
{
    $categories = itemCategories('menu');
    $requestedCategory = $_GET['category'] ?? null;
    $category = is_string($requestedCategory) && isset($categories[$requestedCategory]) ? $requestedCategory : array_key_first($categories);
    $groups = getMenuSubcategories($database);
    $group = $id ? ($groups[$category][$id] ?? null) : ['name' => '', 'position' => 100];
    if ($group === null) {
        http_response_code(404);
        showAdmin($database, 'error', 'Подкатегория не найдена', ['section' => 'menu', 'message' => 'Откройте подкатегорию из списка меню.']);
        return;
    }
    $previousGroup = filter_var($_GET['group'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $listUrl = '/admin/menu' . adminMenuQuery($category, $id ?: ($previousGroup === false ? null : $previousGroup));
    $errors = [];
    if ($method === 'POST') {
        $group = ['name' => postText('name'), 'position' => postText('position')];
        if ($group['name'] === '' || mb_strlen($group['name']) > 80 || str_contains($group['name'], "\n")) {
            $errors['name'] = 'Укажите название одной строкой до 80 символов.';
        }
        if (!preg_match('/^\d{1,5}$/D', $group['position'])) {
            $errors['position'] = 'Укажите число от 0 до 99 999.';
        }
        if (!$errors) {
            if (saveMenuSubcategory($database, $category, $id, $group['name'], (int) $group['position'])) {
                $_SESSION['notice'] = 'Подкатегория сохранена.';
                redirect('/admin/menu' . adminMenuQuery($category, $id ?: (int) $database->lastInsertId()));
            }
            $errors['name'] = 'В этой категории уже есть подкатегория с таким названием.';
        }
        http_response_code(422);
    }
    showAdmin($database, 'menu-subcategory', $id ? 'Настройка подкатегории' : 'Новая подкатегория', [
        'section' => 'menu', 'group' => $group, 'categoryName' => $categories[$category],
        'listUrl' => $listUrl, 'errors' => $errors,
    ]);
}

function landingEditorResponse(int $status, array $data): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

function saveLandingEditor(PDO $database): void
{
    $revision = filter_var(postText('revision'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $json = postText('changes');
    if ($revision === false || strlen($json) > 64000) {
        landingEditorResponse(422, ['error' => 'invalid']);
        return;
    }
    $fields = require dirname(__DIR__) . '/landing-copy.php';
    [$changes, $errors, $valid] = validateLandingCopyChanges($json, $fields);
    if (!$valid || $errors) {
        landingEditorResponse(422, ['error' => 'invalid', 'fields' => $errors]);
        return;
    }
    $copy = getLandingCopy($database);
    if ($copy['revision'] === null) {
        landingEditorResponse(503, ['error' => 'setup']);
        return;
    }
    $overrides = $copy['overrides'];
    foreach ($changes as $key => $text) {
        if ($text === $fields[$key]['default']) {
            unset($overrides[$key]);
        } else {
            $overrides[$key] = $text;
        }
    }
    if ($revision !== $copy['revision'] || !publishLandingCopy($database, $revision, $overrides)) {
        landingEditorResponse(409, ['error' => 'conflict']);
        return;
    }
    landingEditorResponse(200, ['revision' => $revision + 1, 'changes' => $changes]);
}

function editAdminPassword(PDO $database, string $method, string $hash): void
{
    $errors = [];
    if ($method === 'POST') {
        $current = $_POST['current_password'] ?? null;
        $password = $_POST['new_password'] ?? null;
        if (!is_string($current) || $current === '') {
            $errors['current_password'] = 'Введите текущий пароль.';
        }
        if (!validAdminPassword($password)) {
            $errors['new_password'] = 'Введите пароль длиной от 12 до 256 символов.';
        } elseif ($password !== ($_POST['confirm_password'] ?? null)) {
            $errors['confirm_password'] = 'Повторите новый пароль. Пароли должны совпадать.';
        }
        $status = 422;
        if (!$errors) {
            $client = requestClientKey();
            if (!reserveLoginAttempt($database, $client, time())) {
                $status = 429;
                $errors['current_password'] = 'Слишком много попыток. Повторите через 15 минут.';
            } elseif (!password_verify($current, $hash)) {
                $errors['current_password'] = 'Проверьте текущий пароль.';
            } else {
                resetLoginAttempts($database, $client);
                if (hash_equals($current, $password)) {
                    $errors['new_password'] = 'Укажите пароль, который отличается от текущего.';
                } else {
                    $newHash = password_hash($password, PASSWORD_ARGON2ID);
                    if (!changeAdminHash($database, $hash, $newHash)) {
                        showAdminConflict($database, 'password');
                        return;
                    }
                    session_regenerate_id(true);
                    $_SESSION['admin'] = hash('sha256', $newHash);
                    $_SESSION['csrf'] = bin2hex(random_bytes(32));
                    $_SESSION['notice'] = 'Пароль изменён. Для входа на других устройствах используйте новый пароль.';
                    redirect('/admin/password');
                }
            }
        }
        http_response_code($status);
    }
    showAdmin($database, 'password', 'Смена пароля', ['section' => 'password', 'errors' => $errors]);
}

function editContacts(PDO $database, string $method): void
{
    $contacts = getContacts($database);
    $revision = $contacts['revision'];
    $hours = getOpeningHours($database);
    $errors = [];
    if ($method === 'POST') {
        [$contacts, $hours, $errors] = validateContacts($contacts);
        if (!$errors) {
            $upload = null;
            try {
                $upload = saveImageUpload('map_image', 1478);
                $previous = $contacts['map_image'];
                $contacts['map_image'] = $upload ?? $previous;
                if (!saveContacts($database, $contacts, $hours, (int) postText('revision'))) {
                    removeUploadedImage($upload ?? '');
                    showAdminConflict($database, 'contacts');
                    return;
                }
                if ($upload !== null) {
                    removeUploadedImage($previous);
                }
                $_SESSION['notice'] = 'Контакты и график сохранены.';
                redirect('/admin/contacts');
            } catch (InvalidArgumentException $error) {
                $errors['map_image'] = $error->getMessage();
            } catch (Throwable $error) {
                removeUploadedImage($upload ?? '');
                throw $error;
            }
        }
        http_response_code(422);
    }
    showAdmin($database, 'contacts', 'Контакты и часы работы', [
        'section' => 'contacts', 'contacts' => $contacts, 'hours' => $hours, 'days' => getDayNames(), 'errors' => $errors,
        'mapPreview' => preparePublicImage($contacts['map_image']),
        'revision' => $method === 'POST' ? (int) postText('revision') : $revision,
    ]);
}

function editItem(PDO $database, string $section, int $id, string $method, array $categories, ?string $selectedCategory): void
{
    $item = $id ? getItem($database, $section, $id) : [
        'category' => $selectedCategory ?? array_key_first($categories), 'subcategory' => '', 'name' => '', 'description' => '', 'image' => '',
        'price' => '', 'position' => 0, 'visible' => 1, 'available' => 1,
    ];
    if (!$item) {
        http_response_code(404);
        showAdmin($database, 'error', 'Позиция не найдена', ['message' => 'Откройте меню или каталог и выберите позицию из списка.']);
        return;
    }
    $listUrl = '/admin/' . $section;
    $requestedGroup = $_GET['group'] ?? null;
    if ($section === 'menu') {
        $returnCategory = isset($categories[$item['category']]) ? $item['category'] : 'uncategorized';
        $returnGroup = $id ? (int) ($item['subcategory_id'] ?? 0) : filter_var($requestedGroup, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $listUrl .= adminMenuQuery($returnCategory, $returnGroup === false ? null : $returnGroup);
    }
    $revision = $item['revision'] ?? 0;
    $rows = [];
    foreach (getVariants($database)[$id] ?? [] as $volume => $price) {
        $rows[] = [$volume, $price];
    }
    $errors = [];
    $subcategories = $section === 'menu' ? getMenuSubcategories($database) : [];
    if (!$id && is_string($requestedGroup) && isset($subcategories[$item['category']][$requestedGroup])) {
        $item['subcategory'] = $subcategories[$item['category']][$requestedGroup]['name'];
    }
    if ($method === 'POST') {
        [$item, $variants, $rows, $errors] = validateItem($section, $item);
        if (!$errors) {
            $upload = null;
            try {
                $upload = saveImageUpload('image', ITEM_IMAGE_MAX_WIDTH);
                $previous = $item['image'];
                $item['image'] = $upload ?? $previous;
                $savedId = saveItem($database, $section, $id, $item, $variants, (int) postText('revision'));
                if ($savedId === null) {
                    removeUploadedImage($upload ?? '');
                    showAdminConflict($database, $section);
                    return;
                }
                if ($upload !== null) {
                    removeUploadedImage($previous);
                }
                $_SESSION['notice'] = 'Позиция сохранена.';
                $query = $section === 'menu' ? '?category=' . rawurlencode($item['category']) : '';
                redirect('/admin/' . $section . '/' . $savedId . $query);
            } catch (InvalidArgumentException $error) {
                $errors['image'] = $error->getMessage();
            } catch (Throwable $error) {
                removeUploadedImage($upload ?? '');
                throw $error;
            }
        }
        http_response_code(422);
    }
    showAdmin($database, 'item', $id ? 'Редактирование позиции' : 'Новая позиция', [
        'section' => $section, 'item' => $item, 'categories' => $categories, 'rows' => $rows ?: [['', '']],
        'subcategories' => $subcategories, 'itemPreview' => preparePublicImage($item['image']),
        'errors' => $errors, 'revision' => $method === 'POST' ? (int) postText('revision') : $revision, 'listUrl' => $listUrl,
    ]);
}

function showAdminConflict(PDO $database, string $section): void
{
    http_response_code(409);
    showAdmin($database, 'error', 'Данные уже изменились', [
        'section' => $section, 'message' => 'Откройте раздел заново, сверьте опубликованные данные и повторите правку.',
    ]);
}
