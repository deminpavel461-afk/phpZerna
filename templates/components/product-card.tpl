<?php $descriptionId = 'menu-description-' . $section . '-' . $item['id']; ?>
<li class="menu__item card-motion<?= $item['description'] !== '' ? ' menu__item--described' : '' ?><?= $section === 'menu' ? ' menu__item--' . escape($item['category']) : '' ?>"
    <?php if ($item['available']): ?>data-product="<?= escape($item['id']) ?>"<?php endif; ?>>
    <?php if ($item['photo']): ?>
        <div class="menu__photo">
            <?php render('components/responsive-image', [
                'image' => $item['photo'], 'imageClass' => 'menu__image', 'alt' => '',
                'sizes' => '(max-width: 48rem) 76px, 104px',
            ]); ?>
        </div>
    <?php endif; ?>
    <div class="menu__item-copy">
        <div class="menu__item-heading">
            <?php if ($section === 'menu'): ?>
                <h4 class="menu__name" data-product-name><?= escape($item['name']) ?></h4>
            <?php else: ?>
                <h3 class="menu__name" data-product-name><?= escape($item['name']) ?></h3>
            <?php endif; ?>
            <?php if ($item['description'] !== ''): ?>
                <button class="menu__description" type="button" popovertarget="<?= escape($descriptionId) ?>" aria-label="Описание: <?= escape($item['name']) ?>">
                    <span aria-hidden="true">i</span>
                </button>
            <?php endif; ?>
        </div>
        <?php if ($item['description'] !== ''): ?>
            <div class="menu__description-panel" id="<?= escape($descriptionId) ?>" popover role="dialog" aria-label="<?= escape($item['name']) ?>">
                <p class="menu__name"><?= escape($item['name']) ?></p>
                <p><?= escape($item['description']) ?></p>
                <button class="button button--outline" type="button" popovertarget="<?= escape($descriptionId) ?>" popovertargetaction="hide" autofocus>Закрыть</button>
            </div>
        <?php endif; ?>
        <div class="menu__meta">
            <span class="menu__price" data-product-price="<?= escape($item['display_price']) ?>"<?= $item['variants'] ? ' aria-live="polite"' : '' ?>>
                <?= !$item['available'] && $item['variants'] ? 'от ' : '' ?><?= escape(rubles($item['display_price'])) ?>
            </span>
            <?php if ($item['variants'] && $item['available']): ?>
                <label class="menu__volume"<?= count($item['variants']) === 1 ? ' hidden' : '' ?>>
                    <span class="visually-hidden">Объём</span>
                    <select data-product-volume>
                        <?php foreach ($item['variants'] as $volume => $price): ?>
                            <option value="<?= escape($volume) ?>" data-price="<?= escape($price) ?>"><?= escape($volume) ?> мл</option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endif; ?>
            <?php if (count($item['variants']) === 1): ?>
                <span class="menu__category"><?= escape(array_key_first($item['variants'])) ?> мл</span>
            <?php elseif ($item['variants'] === [] && $item['category'] !== 'coffee'): ?>
                <span class="menu__category"><?= escape($categories[$item['category']]) ?></span>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($item['available']): ?>
        <div class="menu__quantity">
            <button class="button button--light menu__step" type="button" data-cart-subtract aria-label="Уменьшить количество: <?= escape($item['name']) ?>" hidden>−</button>
            <span data-product-quantity hidden></span>
            <button class="button menu__step" type="button" data-cart-add aria-label="Добавить в корзину: <?= escape($item['name']) ?>">+</button>
        </div>
    <?php else: ?>
        <span class="menu__availability">Нет в наличии</span>
    <?php endif; ?>
</li>
