<div data-blog-cover<?= $cover ? '' : ' hidden' ?>>
    <?php if ($cover): ?>
        <?php render('components/responsive-image', [
            'image' => $cover, 'imageClass' => 'blog__cover', 'sizes' => '100vw', 'alt' => $alt,
        ]); ?>
    <?php endif; ?>
    <canvas class="blog__cover" role="img" hidden></canvas>
</div>
