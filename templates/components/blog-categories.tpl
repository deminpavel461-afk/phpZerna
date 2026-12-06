<nav class="blog__categories" aria-label="Категории статей">
    <a href="/blog" class="blog__category<?= !empty($preview) ? ' blog__category--selected' : '' ?>"
        <?= empty($preview) && $category === null ? 'aria-current="page"' : '' ?>>Все</a>
    <?php foreach ($categories as $key => $label): ?>
        <a href="/blog?category=<?= escape($key) ?>" class="blog__category"<?= $category === $key ? ' aria-current="page"' : '' ?>><?= escape($label) ?></a>
    <?php endforeach; ?>
</nav>
