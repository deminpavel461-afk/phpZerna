<?php $featured = $articles[$featuredSlug]; ?>
<section class="blog blog--preview section" id="blog" aria-labelledby="blog-title">
    <div class="blog__container">
        <header>
            <h2 class="section-title" id="blog-title">Журнал Зёрен</h2>
            <p class="section-copy">О напитках, выпечке и кофе дома.</p>
        </header>
        <article class="blog__featured">
            <?php if ($featured['cover']): ?>
                <?php render('components/responsive-image', [
                    'image' => $featured['cover'], 'imageClass' => 'blog__cover',
                    'sizes' => '(max-width: 37.49rem) 90vw, 600px', 'alt' => $featured['alt'],
                ]); ?>
            <?php endif; ?>
            <div class="blog__featured-copy">
                <p class="blog__label"><?= escape($categories[$featured['category']]) ?></p>
                <h3><?= escape($featured['title']) ?></h3>
                <p><?= escape($featured['summary']) ?></p>
                <a class="blog__action" href="/blog/<?= escape($featuredSlug) ?>" aria-label="Читать статью «<?= escape($featured['title']) ?>»">Читать статью</a>
            </div>
        </article>
        <?php render('components/blog-categories', ['categories' => $categories, 'category' => null, 'preview' => true]); ?>
        <div class="blog__grid">
            <?php foreach ($articles as $slug => $item): ?>
                <?php if ($slug !== $featuredSlug) render('components/blog-card', compact('item', 'slug', 'categories') + ['heading' => 'h3']); ?>
            <?php endforeach; ?>
        </div>
        <a class="blog__action blog__action--archive" href="/blog">Все статьи <span aria-hidden="true">→</span></a>
    </div>
</section>
