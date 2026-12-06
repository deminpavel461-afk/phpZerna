<?php $signedIn = isset($section); ?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="description" content="Управление сайтом кофейни «Зерна»">
    <title><?= escape($title) ?> · Зерна</title>
    <link rel="stylesheet" href="<?= escape(versionedAsset('/assets/css/base/vars.css')) ?>">
    <link rel="stylesheet" href="<?= escape(versionedAsset('/assets/css/admin.css')) ?>">
    <link rel="stylesheet" href="<?= escape(versionedAsset('/assets/css/blocks/admin.css')) ?>">
    <script src="<?= escape(versionedAsset('/assets/js/modules/admin.js')) ?>" defer></script>
    <?php if ($page === 'blog-article'): ?>
        <link rel="stylesheet" href="<?= escape(versionedAsset('/assets/css/sections/blog.css')) ?>">
        <script src="<?= escape(versionedAsset('/assets/js/modules/blog-live-preview.js')) ?>" defer></script>
    <?php endif; ?>
    <?php if ($migrationBanner !== null): ?>
        <link rel="stylesheet" href="<?= escape(versionedAsset('/assets/css/blocks/migration-banner.css')) ?>">
    <?php endif; ?>
    <?php if ($signedIn): ?>
        <script src="<?= escape(versionedAsset('/assets/js/modules/admin-drawer.js')) ?>" defer></script>
    <?php endif; ?>
    <?php if ($page === 'orders-board'): ?>
        <link rel="stylesheet" href="<?= escape(versionedAsset('/assets/css/blocks/admin-order-board.css')) ?>">
        <script src="<?= escape(versionedAsset('/assets/js/modules/orders-board.js')) ?>" defer></script>
    <?php endif; ?>
    <?php if ($page === 'menu' || $page === 'blog-articles'): ?>
        <script src="<?= escape(versionedAsset('/assets/js/modules/menu-reorder.js')) ?>" defer></script>
    <?php endif; ?>
    <?php if ($page === 'menu'): ?>
        <script src="<?= escape(versionedAsset('/assets/js/modules/menu-actions.js')) ?>" defer></script>
    <?php endif; ?>
</head>
<body class="admin<?= $signedIn ? ' admin--workspace' : ' admin--login' ?><?= $page === 'menu' ? ' admin--menu' : '' ?>">
    <header class="admin__header"<?= $signedIn ? ' data-admin-drawer' : '' ?>>
        <div class="admin__bar">
            <a href="/" class="admin__brand" aria-label="Кофейня «Зёрна», на сайт">
                <?php render('components/wordmark'); ?>
                <small class="admin__brand-caption">Управление кофейней</small>
            </a>
            <?php if ($signedIn): ?>
                <button class="admin__button admin__button--quiet" type="button" aria-haspopup="dialog"
                    aria-controls="admin-navigation-panel" data-drawer-open hidden>Разделы</button>
            <?php endif; ?>
        </div>
        <?php if ($signedIn): ?>
            <div class="admin__nav-home" data-drawer-home>
                <div class="admin__nav-layout" data-drawer-content>
                    <nav class="admin__nav" aria-label="Разделы админ-панели">
                        <?php foreach ($navigation as $key => $label): ?>
                            <a href="/admin/<?= escape($key) ?>"<?= $section === $key ? ' aria-current="page"' : '' ?>
                                <?= $key === 'orders' ? 'aria-label="Заказы, новых ' . escape($newOrderCount) . '"' : '' ?>>
                                <svg class="admin__icon" width="17" height="17" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#<?= escape(['orders' => 'receipt', 'menu' => 'coffee', 'contacts' => 'clock-3', 'landing' => 'file-text', 'reviews' => 'file-text', 'blog' => 'file-text', 'mail' => 'mail', 'migrations' => 'file-text', 'backups' => 'file-text', 'password' => 'key-round'][$key]) ?>"></use></svg>
                                <?= escape($label) ?>
                                <?php if ($key === 'orders'): ?>
                                    <span class="admin__nav-count" aria-hidden="true"><?= escape($newOrderCount) ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                    <div class="admin__nav-footer">
                        <a href="/"><svg class="admin__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/assets/icons/admin.svg#arrow-up-right"></use></svg>На сайт</a>
                        <form action="/admin/logout" method="post">
                            <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
                            <button class="admin__button admin__button--quiet" type="submit">Выйти</button>
                        </form>
                    </div>
                </div>
            </div>
            <dialog class="admin__drawer" id="admin-navigation-panel" aria-label="Разделы админ-панели" data-drawer-dialog>
                <form class="admin__drawer-close" method="dialog">
                    <button class="admin__button admin__button--quiet" type="submit" autofocus>Закрыть</button>
                </form>
            </dialog>
        <?php endif; ?>
    </header>
    <main class="admin__main<?= $page === 'orders-board' ? ' admin__main--orders-board' : '' ?>">
        <h1><?= escape($title) ?></h1>
        <?php if ($migrationBanner !== null): ?>
            <?php render('admin/migration-banner', ['banner' => $migrationBanner, 'csrf' => $csrf]); ?>
        <?php endif; ?>
        <?php if ($notice !== ''): ?><p class="admin__notice" role="status"><?= escape($notice) ?></p><?php endif; ?>
        <?php if ($errors): ?>
            <div class="admin__errors" role="alert">
                <p><?= $page === 'login' ? 'Не удалось войти.' : 'Проверьте поля формы.' ?></p>
                <ul><?php foreach ($errors as $key => $message): ?>
                    <li><a href="#<?= escape($key) ?>"><?= escape($message) ?></a></li>
                <?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
        <?php require __DIR__ . '/' . $page . '.tpl'; ?>
    </main>
</body>
</html>
