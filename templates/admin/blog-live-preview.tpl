<section class="admin__blog-previews" id="blog-live-preview" aria-label="Живой предпросмотр" data-blog-previews hidden>
    <details open>
        <summary>Секция на главной</summary>
        <p class="admin__blog-preview-note">Редактируемая статья показана на месте главной.</p>
        <div class="blog landing-page admin__blog-preview">
            <div class="blog__container">
                <header>
                    <h2 class="section-title">Журнал Зёрен</h2>
                    <p class="section-copy">О напитках, выпечке и кофе дома.</p>
                </header>
                <article class="blog__featured">
                    <?php render('admin/blog-preview-cover', ['cover' => $cover, 'alt' => $article['alt']]); ?>
                    <div class="blog__featured-copy">
                        <p class="blog__label" data-blog-value="category"></p>
                        <h3 data-blog-value="title"></h3>
                        <p data-blog-value="summary"></p>
                        <span class="blog__action">Читать статью</span>
                    </div>
                </article>
                <div class="blog__categories" aria-label="Рубрики">
                    <span class="blog__category blog__category--selected">Все</span>
                    <?php foreach ($categories as $label): ?>
                        <span class="blog__category"><?= escape($label) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php if ($previewCards): ?>
                    <div class="blog__grid">
                        <?php foreach ($previewCards as $slug => $item): ?>
                            <?php render('components/blog-card', compact('item', 'slug', 'categories') + ['heading' => 'h3']); ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <span class="blog__action blog__action--archive">Все статьи →</span>
            </div>
        </div>
    </details>
    <details open>
        <summary>Страница статьи</summary>
        <article class="blog landing-page admin__blog-preview">
            <div class="blog__container blog__container--article">
                <header>
                    <p class="blog__label" data-blog-value="articleLabel"></p>
                    <h2 class="section-title" data-blog-value="title"></h2>
                    <p class="section-copy" data-blog-value="summary"></p>
                </header>
                <?php render('admin/blog-preview-cover', ['cover' => $cover, 'alt' => $article['alt']]); ?>
                <div class="blog__prose">
                    <p data-blog-value="intro"></p>
                    <h3 class="section-title" data-blog-value="heading"></h3>
                    <p data-blog-value="body"></p>
                </div>
                <aside class="blog__related" data-blog-related hidden>
                    <p class="blog__label">Читайте также</p>
                    <p data-blog-value="related"></p>
                </aside>
            </div>
        </article>
    </details>
    <p role="status" data-blog-cover-status hidden></p>
</section>
