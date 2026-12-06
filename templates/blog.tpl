<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= escape($description) ?>">
    <title><?= escape($title) ?> · Журнал Зёрен</title>
    <?php if (!empty($preview)): ?>
        <meta name="robots" content="noindex, nofollow">
    <?php else: ?>
        <link rel="canonical" href="<?= escape(getPublicSiteOrigin() . $path) ?>">
    <?php endif; ?>
    <?php foreach (versionedStylesheetImports('/assets/css/main.css') as $stylesheet): ?>
        <link rel="stylesheet" href="<?= escape($stylesheet) ?>">
    <?php endforeach; ?>
</head>
<body class="landing-page">
    <main class="blog section">
        <?php if ($article): ?>
            <article class="blog__container blog__container--article">
                <?php if (!empty($preview)): ?>
                    <p class="blog__label">Предпросмотр статьи</p>
                <?php else: ?>
                    <a class="blog__back" href="/blog">← Все статьи</a>
                <?php endif; ?>
                <header>
                    <?php if (isset($categories[$article['category']])): ?>
                        <p class="blog__label"><?= escape($categories[$article['category']]) ?><?php if ($article['topic'] !== ''): ?> · <?= escape($article['topic']) ?><?php endif; ?></p>
                    <?php elseif ($article['topic'] !== ''): ?>
                        <p class="blog__label"><?= escape($article['topic']) ?></p>
                    <?php endif; ?>
                    <h1 class="section-title"><?= escape($title) ?></h1>
                    <p class="section-copy"><?= escape($description) ?></p>
                </header>
                <?php if ($article['cover']): ?>
                    <?php render('components/responsive-image', [
                        'image' => $article['cover'], 'imageClass' => 'blog__cover',
                        'sizes' => '(max-width: 53rem) 92vw, 820px', 'alt' => $article['alt'],
                    ]); ?>
                <?php endif; ?>
                <div class="blog__prose">
                    <p><?= escape($article['intro']) ?></p>
                    <?php if ($article['heading'] !== ''): ?><h2 class="section-title"><?= escape($article['heading']) ?></h2><?php endif; ?>
                    <?php if ($article['body'] !== ''): ?>
                    <p><?= escape($article['body']) ?></p>
                    <?php endif; ?>
                </div>
                <?php if ($related): ?><aside class="blog__related" aria-labelledby="blog-related-title">
                    <h2 class="blog__label" id="blog-related-title">Читайте также</h2>
                    <a href="/blog/<?= escape($article['related']) ?>"><?= escape($related['title']) ?> <span aria-hidden="true">→</span></a>
                </aside><?php endif; ?>
            </article>
        <?php else: ?>
            <div class="blog__container">
                <a class="blog__back" href="/#blog">← На главную</a>
                <header>
                    <h1 class="section-title"><?= escape($title) ?></h1>
                    <p class="section-copy"><?= escape($description) ?></p>
                </header>
                <?php render('components/blog-categories', compact('categories', 'category')); ?>
                <?php if (!$articles): ?><p>В этой подборке пока нет статей.</p><?php endif; ?>
                <div class="blog__grid">
                    <?php foreach ($articles as $slug => $item): ?>
                        <?php render('components/blog-card', compact('item', 'slug', 'categories') + ['heading' => 'h2']); ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
