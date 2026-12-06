<?php if ($reviews || $editor): ?>
<section class="reviews section" id="reviews" aria-labelledby="reviews-title">
    <div class="container">
        <h2 class="section-title reviews__heading" id="reviews-title"><?= $landingText('reviews.title') ?></h2>
        <?php if ($reviews): ?>
            <div class="reviews__carousel" data-reviews-carousel>
                <div class="reviews__grid" data-reviews-grid>
                    <?php foreach ($reviews as $review): ?>
                        <article class="reviews__card" data-review>
                            <?php if ($review['portrait']): ?>
                                <?php render('components/responsive-image', [
                                    'image' => $review['portrait'], 'imageClass' => 'reviews__portrait',
                                    'sizes' => '(min-width: 70rem) 126px, (min-width: 54rem) 11.25vw, 96px', 'alt' => '',
                                ]); ?>
                            <?php else: ?>
                                <svg class="reviews__portrait reviews__portrait--placeholder" width="112" height="112" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><circle cx="24" cy="19" r="6"/><path d="M12 37a12 12 0 0 1 24 0Z"/></svg>
                            <?php endif; ?>
                            <h3 class="reviews__author" data-review-author><?= escape($review['author']) ?></h3>
                            <p class="reviews__rating">
                                <span class="visually-hidden">Оценка <?= escape($review['rating']) ?> из 5</span>
                                <?php for ($star = 1; $star <= 5; $star++): ?>
                                    <svg width="20" height="20" viewBox="0 0 24 24" class="reviews__star<?= $star <= $review['rating'] ? ' reviews__star--filled' : '' ?>" aria-hidden="true" focusable="false"><path d="m12 2 3 6.2 6.8 1-4.9 4.8 1.2 6.8-6.1-3.2-6.1 3.2 1.2-6.8-4.9-4.8 6.8-1Z"/></svg>
                                <?php endfor; ?>
                            </p>
                            <blockquote class="reviews__quote"><?= escape($review['body']) ?></blockquote>
                            <?php if ($review['source'] !== ''): ?>
                                <p class="reviews__source"><?= escape($review['source']) ?></p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php if (count($reviews) > 1): ?>
                    <div class="reviews__controls" data-review-controls hidden>
                        <button class="reviews__button reviews__button--previous" type="button" aria-label="Предыдущий отзыв" data-review-previous>
                            <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m17 4-10 8 10 8"/></svg>
                        </button>
                        <button class="reviews__button reviews__button--next" type="button" aria-label="Следующий отзыв" data-review-next>
                            <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m7 4 10 8-10 8"/></svg>
                        </button>
                    </div>
                    <div class="reviews__pagination" role="group" aria-label="Выбрать отзыв" data-review-pagination hidden></div>
                    <p class="visually-hidden" role="status" data-review-status></p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p>Добавьте и опубликуйте отзыв в админ-панели.</p>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>
