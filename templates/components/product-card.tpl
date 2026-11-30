<li class="menu__item card-motion<?= $section === 'menu' ? ' menu__item--' . escape($item['category']) : '' ?>"
    <?php if ($item['available']): ?>data-product="<?= escape($item['id']) ?>"<?php endif; ?>>
    <?php if ($item['photo']): ?>
        <div class="menu__photo">
            <?php render('components/responsive-image', [
                'image' => $item['photo'], 'imageClass' => 'menu__image', 'alt' => '',
                'sizes' => '(max-width: 42rem) 52vw, (max-width: 90rem) 17vw, 245px',
            ]); ?>
            <?php if ($item['image'] === 'assets/images/cappuccino-full.webp'): ?>
                <span class="menu__steam" aria-hidden="true"><span></span><span></span><span></span></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="menu__item-copy">
        <p class="menu__category"><?= escape($categories[$item['category']]) ?></p>
        <?php if ($section === 'menu'): ?>
            <h4 class="menu__name" data-product-name><?= escape($item['name']) ?></h4>
        <?php else: ?>
            <h3 class="menu__name" data-product-name><?= escape($item['name']) ?></h3>
        <?php endif; ?>
        <?php if ($item['description'] !== ''): ?><p class="menu__description"><?= escape($item['description']) ?></p><?php endif; ?>
        <?php if ($item['variants'] && $item['available']): ?>
            <label class="menu__volume">Объём
                <select data-product-volume>
                    <?php foreach ($item['variants'] as $volume => $price): ?>
                        <option value="<?= escape($volume) ?>" data-price="<?= escape($price) ?>"><?= escape($volume) ?> мл</option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>
        <div class="menu__purchase">
            <p class="menu__price" data-product-price="<?= escape($item['display_price']) ?>"<?= $item['variants'] ? ' aria-live="polite"' : '' ?>>
                <?= !$item['available'] && $item['variants'] ? 'от ' : '' ?><?= escape(rubles($item['display_price'])) ?>
            </p>
            <?php if ($item['available']): ?>
                <div class="menu__quantity">
                    <button class="button button--light menu__step" type="button" data-cart-subtract aria-label="Уменьшить количество: <?= escape($item['name']) ?>" hidden>−</button>
                    <span data-product-quantity hidden></span>
                    <button class="button menu__step" type="button" data-cart-add aria-label="Добавить в корзину: <?= escape($item['name']) ?>">+</button>
                </div>
            <?php else: ?>
                <span class="menu__availability">Нет в наличии</span>
            <?php endif; ?>
        </div>
    </div>
</li>
