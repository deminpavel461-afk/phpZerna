<article class="blog__card">
    <?php if ($item['cover']): ?>
        <?php render('components/responsive-image', [
            'image' => $item['cover'], 'imageClass' => 'blog__thumbnail', 'alt' => $item['alt'],
            'sizes' => '(max-width: 37.49rem) 88px, (max-width: 59.99rem) 42vw, 350px',
        ]); ?>
    <?php endif; ?>
    <div class="blog__card-copy">
        <p class="blog__label"><?= escape($categories[$item['category']]) ?></p>
        <<?= $heading ?>><?= escape($item['title']) ?></<?= $heading ?>>
        <p class="blog__summary"><?= escape($item['summary']) ?></p>
        <a class="blog__action blog__action--quiet" href="/blog/<?= escape($slug) ?>"
            aria-label="Читать статью «<?= escape($item['title']) ?>»">Читать статью</a>
    </div>
</article>
