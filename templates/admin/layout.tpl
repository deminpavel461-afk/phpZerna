<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="description" content="Управление сайтом кофейни «Зерна»">
    <title><?= escape($title) ?> · Зерна</title>
    <link rel="stylesheet" href="<?= escape(versionedAsset('/assets/css/admin.css')) ?>">
    <link rel="stylesheet" href="<?= escape(versionedAsset('/assets/css/blocks/admin.css')) ?>">
    <script src="<?= escape(versionedAsset('/assets/js/modules/admin.js')) ?>" defer></script>
    <?php if ($page === 'orders-board'): ?>
        <link rel="stylesheet" href="<?= escape(versionedAsset('/assets/css/blocks/admin-order-board.css')) ?>">
        <script src="<?= escape(versionedAsset('/assets/js/modules/orders-board.js')) ?>" defer></script>
    <?php endif; ?>
    <?php if ($page === 'menu'): ?>
        <script src="<?= escape(versionedAsset('/assets/js/modules/menu-reorder.js')) ?>" defer></script>
        <script src="<?= escape(versionedAsset('/assets/js/modules/menu-actions.js')) ?>" defer></script>
    <?php endif; ?>
</head>
<body class="admin">
    <header class="admin__header">
        <div class="admin__bar">
            <a href="/" class="admin__brand">Зерна <span>Кофейня</span></a>
            <?php if (isset($section)): ?>
                <form action="/admin/logout" method="post">
                    <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
                    <button class="admin__button admin__button--quiet" type="submit">Выйти</button>
                </form>
            <?php endif; ?>
        </div>
        <?php if (isset($section)): ?>
            <nav class="admin__nav" aria-label="Разделы админ-панели">
                <?php foreach (['orders' => 'Заказы', 'menu' => 'Меню', 'contacts' => 'Контакты и график', 'landing' => 'Тексты лендинга', 'mail' => 'Почта', 'password' => 'Пароль'] as $key => $label): ?>
                    <a href="/admin/<?= escape($key) ?>" <?= $section === $key ? 'aria-current="page"' : '' ?>
                        <?php if ($key === 'orders'): ?>aria-label="Заказы, новых <?= escape($newOrderCount) ?>"<?php endif; ?>>
                        <?= escape($key === 'orders' ? $label . ' (' . $newOrderCount . ')' : $label) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </header>
    <main class="admin__main<?= $page === 'orders-board' ? ' admin__main--orders-board' : '' ?>">
        <h1><?= escape($title) ?></h1>
        <?php if ($notice !== ''): ?><p class="admin__notice" role="status"><?= escape($notice) ?></p><?php endif; ?>
        <?php if ($errors): ?>
            <div class="admin__errors" role="alert">
                <p>Проверьте поля формы.</p>
                <ul><?php foreach ($errors as $key => $message): ?>
                    <li><a href="#<?= escape($key) ?>"><?= escape($message) ?></a></li>
                <?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
        <?php require __DIR__ . '/' . $page . '.tpl'; ?>
    </main>
</body>
</html>
