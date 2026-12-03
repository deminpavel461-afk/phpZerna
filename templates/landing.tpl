<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= escape($description) ?>">
    <title>Зерна — кофейня · <?= escape($contacts['short_address']) ?></title>
    <link rel="describedby" href="/llms.txt">
    <meta name="theme-color" content="#2e5040">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" sizes="192x192" href="/assets/icons/app-192.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/icons/app-180.png">
    <?php foreach ($landingStyles as $stylesheet): ?>
        <link rel="stylesheet" href="<?= escape($stylesheet) ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="<?= escape(versionedAsset('/assets/css/sections/menu-groups.css')) ?>">
    <?php if ($editor): ?>
        <link rel="stylesheet" href="<?= escape(versionedAsset('/assets/css/blocks/landing-editor.css')) ?>">
        <script src="<?= escape(versionedAsset('/assets/js/modules/landing-editor.js')) ?>" defer></script>
    <?php else: ?>
        <script src="<?= escape(versionedAsset('/assets/js/modules/section-navigation.js')) ?>" defer></script>
        <script src="<?= escape(versionedAsset('/assets/js/modules/cart.js')) ?>" defer></script>
    <?php endif; ?>
    <script src="<?= escape(versionedAsset('/assets/js/modules/menu-navigation.js')) ?>" defer></script>
</head>
<body id="top" class="landing-page<?= $editor ? ' landing-edit-mode' : '' ?>">
    <a class="skip-link" href="#main">К содержанию</a>
    <?php if ($editor): ?>
        <?php render('admin/landing-editor', compact('editorCsrf', 'editorRevision')); ?>
    <?php endif; ?>
    <div class="page">
        <header class="site-header" data-site-header>
            <div class="container site-header__inner">
                <a class="wordmark" href="#top" aria-label="Кофейня «Зёрна», к началу страницы">
                    <svg width="140" height="40" viewBox="0 0 364 104" aria-hidden="true" focusable="false">
                        <defs>
                            <path id="wordmark-bean" fill-rule="evenodd" d="M.2 7C-.8 1.9 3.8-1.7 8.4.7c4.3 2.2 6.9 7.1 5.8 10.2-1.2 3.5-5.6 4.5-9.1 2.4C2.5 11.8.8 9.8.2 7Zm2.5-4.5c.2 4.1 5.5 4.2 5.8 9.4 1.3-3.3-1.4-5.3-3.5-7.1-1-.9-1.8-1.5-2.3-2.3Z"/>
                            <g id="wordmark-art">
                                <g transform="translate(1 10)">
                                    <path class="wordmark__accent" d="M22 53a17 17 0 0 1 34 0Z"/>
                                    <path fill="none" stroke="currentColor" stroke-width="6" stroke-linejoin="round" d="M6 78V41a33 33 0 0 1 66 0v37Z"/>
                                    <path fill="none" stroke="currentColor" stroke-width="5" d="M7 53h64M39 54v22"/>
                                </g>
                                <text class="wordmark__name" x="224" y="83" text-anchor="middle" font-size="91" letter-spacing="-4">Зерна</text>
                                <use class="wordmark__accent" href="#wordmark-bean" transform="translate(156 20) rotate(-16 7 7)"/>
                                <use class="wordmark__accent" href="#wordmark-bean" transform="translate(177 20) rotate(15 7 7)"/>
                            </g>
                        </defs>
                        <use href="#wordmark-art"/>
                    </svg>
                </a>
                <button class="button button--link site-header__toggle" type="button" aria-expanded="false" aria-controls="site-navigation" data-nav-toggle hidden><span class="site-header__burger" aria-hidden="true"></span><span class="visually-hidden">Меню сайта</span></button>
                <nav class="site-header__nav" id="site-navigation" aria-label="Разделы лендинга" data-section-nav>
                    <a href="#menu">Меню</a>
                    <?php if ($catalogItems): ?><a href="#catalog">Каталог</a><?php endif; ?>
                    <a href="#benefits">Почему у нас</a>
                    <a href="#atmosphere">Атмосфера</a>
                    <a href="#reviews">Отзывы</a>
                    <a href="#visit">Контакты</a>
                    <a class="site-header__reservation" href="#order">Бронь</a>
                </nav>
                <div class="site-header__actions">
                    <a class="button button--outline site-header__book" href="#order">Забронировать столик</a>
                    <span class="site-header__cart-slot" data-cart-dock></span>
                </div>
            </div>
        </header>

        <main id="main" tabindex="-1">
            <section class="hero" aria-labelledby="hero-title">
                <div class="container hero__inner">
                    <div class="hero__copy">
                        <p class="section-label"><?= escape($contacts['short_address']) ?> · <?= escape($hours) ?></p>
                        <h1 class="hero__title" id="hero-title"><?= $landingText('hero.title') ?></h1>
                        <p class="hero__description"><?= $landingText('hero.description') ?></p>
                        <div class="actions">
                            <a class="button" href="#menu">Посмотреть меню</a>
                            <a class="button button--link" href="#menu" data-cart-open-if-filled>Заказать доставку</a>
                        </div>
                    </div>
                    <img class="hero__image" src="/assets/images/hero-625w.webp" srcset="/assets/images/hero-625w.webp 625w, /assets/images/hero.webp 1250w" sizes="(max-width: 48rem) 100vw, (max-width: 70rem) 66vw, 740px" alt="Кофе и круассан на столике у окна кофейни" width="1250" height="1042" fetchpriority="high">
                </div>
            </section>

            <div class="container hero-links">
                <a class="button button--link" href="<?= escape($contacts['map_url']) ?>">Построить маршрут</a>
                <a class="button button--outline" href="#order">Забронировать столик</a>
            </div>

            <section class="menu section" id="menu" aria-labelledby="menu-title">
                <div class="container menu__panel menu__panel--managed">
                    <div class="menu__heading">
                        <h2 class="section-title" id="menu-title"><?= $landingText('menu.title') ?></h2>
                        <p class="menu__delivery">Доставка · <?= escape(rubles($deliveryFee)) ?></p>
                    </div>
                    <div class="menu__toolbar">
                        <?php if ($menuGroups): ?>
                            <fieldset class="menu__filters">
                                <legend class="visually-hidden">Категория меню</legend>
                                <?php foreach ($menuGroups as $value => $groups): ?>
                                    <input class="menu__filter-input visually-hidden" type="radio" name="menu-category" id="menu-<?= escape($value) ?>" value="<?= escape($value) ?>"<?= $value === array_key_first($menuGroups) ? ' checked' : '' ?>>
                                    <label class="menu__filter" for="menu-<?= escape($value) ?>"><?= escape($menuCategories[$value]) ?></label>
                                <?php endforeach; ?>
                            </fieldset>
                        <?php endif; ?>
                        <div class="menu__cart-home" data-cart-home>
                            <button class="button button--light site-header__cart" type="button" data-cart-open aria-haspopup="dialog" aria-controls="cart">
                                Корзина <span class="site-header__count" data-cart-count>0</span>
                            </button>
                        </div>
                    </div>
                    <?php if ($menuGroups): ?>
                        <div class="menu__groups" data-menu-groups>
                            <?php foreach ($menuGroups as $category => $groups): ?>
                                <div class="menu__family menu__family--<?= escape($category) ?>" data-menu-family>
                                    <?php if (count($groups) > 1): ?>
                                        <nav class="menu__subnav" aria-label="Подкатегории меню" data-menu-subnav hidden>
                                            <?php foreach ($groups as $index => $group): ?>
                                                <a href="#menu-group-<?= escape($category) ?>-<?= escape($index) ?>"><?= escape($group['name'] ?: 'Другие позиции') ?></a>
                                            <?php endforeach; ?>
                                        </nav>
                                    <?php endif; ?>
                                    <div class="menu__family-content">
                                        <?php foreach ($groups as $index => $group): ?>
                                            <section class="menu__group" id="menu-group-<?= escape($category) ?>-<?= escape($index) ?>" data-menu-group>
                                                <h3 class="menu__group-title"><?= escape($group['name'] ?: (count($groups) > 1 ? 'Другие позиции' : $menuCategories[$category])) ?></h3>
                                                <ul class="menu__grid" data-menu-grid aria-label="<?= escape($group['name'] ?: $menuCategories[$category]) ?>">
                                                    <?php foreach ($group['items'] as $item): ?>
                                                        <?php render('components/product-card', ['item' => $item, 'section' => 'menu', 'categories' => $menuCategories]); ?>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </section>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p>Меню пока пусто.</p>
                    <?php endif; ?>
                    <?php if ($menuGroups): ?>
                        <p class="menu__feedback" data-cart-feedback role="status"></p>
                    <?php endif; ?>
                </div>
            </section>

            <section class="benefits section" id="benefits" aria-labelledby="benefits-title">
                <div class="container">
                    <h2 class="section-title" id="benefits-title"><?= $landingText('benefits.title') ?></h2>
                    <ul class="benefits__grid">
                        <li class="benefits__item">
                            <span class="benefits__icon"><img src="/assets/icons/flame.svg" alt="" width="28" height="28"></span>
                            <h3 class="benefits__title"><?= $landingText('benefits.roast.title') ?></h3>
                            <p><?= $landingText('benefits.roast.body') ?></p>
                        </li>
                        <li class="benefits__item">
                            <span class="benefits__icon"><img src="/assets/icons/zap.svg" alt="" width="28" height="28"></span>
                            <h3 class="benefits__title"><?= $landingText('benefits.speed.title') ?></h3>
                            <p><?= $landingText('benefits.speed.body') ?></p>
                        </li>
                        <li class="benefits__item">
                            <span class="benefits__icon"><img src="/assets/icons/laptop.svg" alt="" width="28" height="28"></span>
                            <h3 class="benefits__title"><?= $landingText('benefits.work.title') ?></h3>
                            <p><?= $landingText('benefits.work.body') ?></p>
                        </li>
                    </ul>
                </div>
            </section>

            <?php if ($catalogItems): ?>
                <section class="menu section" id="catalog" aria-labelledby="catalog-title">
                    <div class="container menu__panel">
                        <h2 class="section-title" id="catalog-title"><?= $landingText('catalog.title') ?></h2>
                        <ul class="menu__grid">
                            <?php foreach ($catalogItems as $item): ?>
                                <?php render('components/product-card', ['item' => $item, 'section' => 'catalog', 'categories' => $catalogCategories]); ?>
                            <?php endforeach; ?>
                        </ul>
                        <div class="menu__footer">
                            <span class="menu__feedback" data-cart-feedback role="status"></span>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <section class="coffee-process section" aria-labelledby="process-title">
                <div class="container coffee-process__panel">
                    <div class="coffee-process__copy">
                        <p class="section-label"><?= $landingText('process.label') ?></p>
                        <h2 class="section-title" id="process-title"><?= $landingText('process.title') ?></h2>
                        <p class="section-copy"><?= $landingText('process.body') ?></p>
                        <ul class="coffee-process__steps">
                            <li><img src="/assets/icons/sprout.svg" alt="" width="30" height="30"> Зерно</li>
                            <li><img src="/assets/icons/flame.svg" alt="" width="30" height="30"> Обжарка</li>
                            <li><img src="/assets/icons/coffee.svg" alt="" width="30" height="30"> Чашка кофе</li>
                        </ul>
                    </div>
                    <img class="coffee-process__image" src="/assets/images/roast-zerna-630w.webp" srcset="/assets/images/roast-zerna-630w.webp 630w, /assets/images/roast-zerna.webp 1260w" sizes="(max-width: 48rem) 100vw, (max-width: 70rem) 68vw, 760px" alt="Пачка кофе «Зёрна» с логотипом в виде арочного окна рядом с ростером и обжаренными зёрнами" width="1260" height="840" loading="lazy">
                </div>
            </section>

            <section class="atmosphere section" id="atmosphere" aria-labelledby="atmosphere-title">
                <div class="container">
                    <h2 class="section-title" id="atmosphere-title"><?= $landingText('atmosphere.title') ?></h2>
                    <p class="section-copy"><?= $landingText('atmosphere.body') ?></p>
                    <div class="atmosphere__grid">
                        <figure tabindex="0" class="atmosphere__tile card-motion atmosphere__tile--interior">
                            <img src="/assets/images/interior-420w.webp" srcset="/assets/images/interior-420w.webp 420w, /assets/images/interior.webp 840w" sizes="(max-width: 46rem) 91vw, (max-width: 90rem) 52vw, 735px" alt="" width="840" height="416" loading="lazy">
                            <figcaption><?= $landingText('atmosphere.interior') ?></figcaption>
                        </figure>
                        <figure tabindex="0" class="atmosphere__tile card-motion atmosphere__tile--barista">
                            <img src="/assets/images/barista-420w.webp" srcset="/assets/images/barista-420w.webp 420w, /assets/images/barista.webp 840w" sizes="(max-width: 46rem) 44vw, (max-width: 90rem) 27vw, 360px" alt="" width="840" height="416" loading="lazy">
                            <figcaption><?= $landingText('atmosphere.barista') ?></figcaption>
                        </figure>
                        <figure tabindex="0" class="atmosphere__tile card-motion atmosphere__tile--display">
                            <img src="/assets/images/display-420w.webp" srcset="/assets/images/display-420w.webp 420w, /assets/images/display.webp 840w" sizes="(max-width: 46rem) 44vw, (max-width: 90rem) 27vw, 360px" alt="" width="840" height="416" loading="lazy">
                            <figcaption><?= $landingText('atmosphere.display') ?></figcaption>
                        </figure>
                        <figure tabindex="0" class="atmosphere__tile card-motion atmosphere__tile--guests">
                            <img src="/assets/images/guests-420w.webp" srcset="/assets/images/guests-420w.webp 420w, /assets/images/guests.webp 840w" sizes="(max-width: 46rem) 91vw, (max-width: 90rem) 52vw, 735px" alt="" width="840" height="416" loading="lazy">
                            <figcaption><?= $landingText('atmosphere.guests') ?></figcaption>
                        </figure>
                    </div>
                </div>
            </section>

            <section class="reviews section" id="reviews" aria-labelledby="reviews-title">
                <div class="container">
                    <div class="reviews__header">
                        <div>
                            <h2 class="section-title" id="reviews-title"><?= $landingText('reviews.title') ?></h2>
                            <p class="section-copy">Примеры для макета. Авторы вымышлены, портреты иллюстративные.</p>
                        </div>
                        <ul class="reviews__sources" aria-label="Площадки с отзывами">
                            <li><img src="/assets/icons/star.svg" alt="" width="20" height="20"> <span><strong>Яндекс Карты</strong><small>Рейтинг уточняется</small></span></li>
                            <li><img src="/assets/icons/star.svg" alt="" width="20" height="20"> <span><strong>2ГИС</strong><small>Рейтинг уточняется</small></span></li>
                        </ul>
                    </div>
                    <div class="reviews__grid">
                        <article class="reviews__card card-motion" tabindex="0">
                            <div class="reviews__author">
                                <img class="reviews__portrait" src="/assets/images/review-alexey-62w.webp" srcset="/assets/images/review-alexey-62w.webp 62w, /assets/images/review-alexey-124w.webp 124w" sizes="62px" alt="" width="62" height="62" loading="lazy">
                                <p><strong>Алексей</strong><span>Кофе с собой</span></p>
                            </div>
                            <h3 class="reviews__title"><img src="/assets/icons/quote.svg" alt="" width="18" height="18"> Капучино по дороге</h3>
                            <blockquote>«Зашёл за капучино по дороге на работу. Попросил сделать напиток с собой и без сиропа. Забрал стакан и продолжил путь до метро.»</blockquote>
                            <p class="reviews__example">Пример отзыва</p>
                        </article>
                        <article class="reviews__card card-motion" tabindex="0">
                            <div class="reviews__author">
                                <img class="reviews__portrait" src="/assets/images/review-marina-62w.webp" srcset="/assets/images/review-marina-62w.webp 62w, /assets/images/review-marina-124w.webp 124w" sizes="62px" alt="" width="62" height="62" loading="lazy">
                                <p><strong>Марина</strong><span>Выпечка</span></p>
                            </div>
                            <h3 class="reviews__title"><img src="/assets/icons/quote.svg" alt="" width="18" height="18"> Завтрак у окна</h3>
                            <blockquote>«Взяла кофе и миндальный круассан. У круассана хрустящая корочка, а внутри мягкая миндальная начинка. Села у окна и спокойно позавтракала перед прогулкой.»</blockquote>
                            <p class="reviews__example">Пример отзыва</p>
                        </article>
                        <article class="reviews__card card-motion" tabindex="0">
                            <div class="reviews__author">
                                <img class="reviews__portrait" src="/assets/images/review-anna-62w.webp" srcset="/assets/images/review-anna-62w.webp 62w, /assets/images/review-anna-124w.webp 124w" sizes="62px" alt="" width="62" height="62" loading="lazy">
                                <p><strong>Анна</strong><span>Работа в кофейне</span></p>
                            </div>
                            <h3 class="reviews__title"><img src="/assets/icons/quote.svg" alt="" width="18" height="18"> Столик для ноутбука</h3>
                            <blockquote>«Зашла с ноутбуком между встречами. Выбрала столик у розетки, подключилась к Wi‑Fi и разобрала почту за чашкой фильтра. В зале было тихо.»</blockquote>
                            <p class="reviews__example">Пример отзыва</p>
                        </article>
                    </div>
                </div>
            </section>

            <section class="visit section" id="visit" aria-labelledby="visit-title">
                <div class="container visit__inner">
                    <div>
                        <h2 class="section-title" id="visit-title"><?= $landingText('visit.title') ?></h2>
                        <address class="visit__details">
                            <p><img src="/assets/icons/map-pin.svg" alt="" width="23" height="23"> <span><?= escape($address) ?></span></p>
                            <p><img src="/assets/icons/timer.svg" alt="" width="23" height="23"> <span><?= escape($hours) ?></span></p>
                            <?php if ($contacts['landmark'] !== ''): ?><p><img src="/assets/icons/signpost.svg" alt="" width="23" height="23"> <span><?= escape($contacts['landmark']) ?></span></p><?php endif; ?>
                        </address>
                        <div class="actions">
                            <a class="button" href="<?= escape($contacts['map_url']) ?>">Построить маршрут</a>
                            <?php if ($phone !== ''): ?>
                                <?php render('components/phone-button', compact('phone', 'phoneHref')); ?>
                            <?php endif; ?>
                        </div>
                        <?php if ($phone !== ''): ?>
                            <p class="visit__note"><a href="<?= escape($phoneHref) ?>"><?= escape($phone) ?></a></p>
                        <?php endif; ?>
                    </div>
                    <?php if ($mapImage): ?>
                        <a class="visit__map-link" href="<?= escape($contacts['map_url']) ?>" aria-label="Построить маршрут до кофейни">
                            <?php render('components/responsive-image', [
                                'image' => $mapImage, 'imageClass' => 'visit__map-image',
                                'sizes' => '(max-width: 52rem) 91vw, (max-width: 90rem) 47vw, 660px',
                                'alt' => 'Схема проезда. ' . $address,
                            ]); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </section>

            <section class="order section" id="order" aria-labelledby="order-title">
                <div class="container order__panel">
                    <div class="order__copy">
                        <h2 class="section-title" id="order-title"><?= $landingText('booking.title') ?></h2>
                        <p class="section-copy"><?= $landingText('booking.intro') ?></p>
                        <p class="order__hours"><?= escape($hours) ?></p>
                    </div>
                    <form class="order-form" action="/bookings#order" method="post" aria-describedby="order-note">
                        <input type="hidden" name="request_key" value="<?= escape($bookingForm['key']) ?>">
                        <?php $bookingErrors = $bookingForm['errors']; ?>
                        <?php if ($bookingErrors): ?>
                            <ul role="alert">
                                <?php foreach ($bookingErrors as $key => $message): ?>
                                    <li id="booking-error-<?= escape($key) ?>"><?= escape($message) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php elseif ($bookingReceived): ?>
                            <p role="status">Мы получили заявку. Сотрудник позвонит вам, чтобы согласовать бронь.</p>
                        <?php endif; ?>
                        <fieldset class="order-form__fieldset" <?= $bookingEnabled ? '' : 'disabled' ?>>
                            <legend class="order-form__legend">Бронь столика</legend>
                            <div class="order-form__fields">
                                <label class="order-form__field" for="order-name">Имя
                                    <input type="text" id="order-name" name="name" autocomplete="name" placeholder="Как к вам обращаться"
                                        required maxlength="80" value="<?= escape($bookingForm['values']['name'] ?? '') ?>"
                                        <?= isset($bookingErrors['name']) ? 'aria-invalid="true" aria-describedby="booking-error-name"' : '' ?>>
                                </label>
                                <label class="order-form__field" for="order-phone">Телефон
                                    <input type="tel" id="order-phone" name="phone" autocomplete="tel" placeholder="+7 (___) ___-__-__"
                                        required maxlength="32" value="<?= escape($bookingForm['values']['phone'] ?? '') ?>"
                                        <?= isset($bookingErrors['phone']) ? 'aria-invalid="true" aria-describedby="booking-error-phone"' : '' ?>>
                                </label>
                                <label class="order-form__field" for="reservation-date">Дата и время в Санкт-Петербурге
                                    <input type="datetime-local" id="reservation-date" name="date" required
                                        value="<?= escape($bookingForm['values']['date'] ?? '') ?>"
                                        <?= isset($bookingErrors['date']) ? 'aria-invalid="true" aria-describedby="booking-error-date"' : '' ?>>
                                </label>
                                <label class="order-form__field" for="reservation-count">Количество гостей
                                    <input type="number" id="reservation-count" name="guests" required min="1" max="99" step="1" inputmode="numeric"
                                        value="<?= escape($bookingForm['values']['guests'] ?? '') ?>"
                                        <?= isset($bookingErrors['guests']) ? 'aria-invalid="true" aria-describedby="booking-error-guests"' : '' ?>>
                                </label>
                            </div>
                            <label class="order-form__field" for="order-comment">Комментарий
                                <textarea id="order-comment" name="comment" rows="2" maxlength="500" placeholder="Необязательно"
                                    <?= isset($bookingErrors['comment']) ? 'aria-invalid="true" aria-describedby="booking-error-comment"' : '' ?>><?= escape($bookingForm['values']['comment'] ?? '') ?></textarea>
                            </label>
                        </fieldset>
                        <div class="order-form__footer">
                            <p id="order-note"><?php if ($bookingEnabled): ?>
                                Сотрудник подтвердит бронь по телефону. <a href="<?= escape($privacyUrl) ?>">Политика обработки данных</a>.
                            <?php else: ?>Форма брони временно недоступна.<?php endif; ?></p>
                            <button class="button" type="submit" <?= $bookingEnabled ? '' : 'disabled' ?>>Отправить заявку</button>
                        </div>
                    </form>
                </div>
            </section>
        </main>

        <footer class="site-footer dark-mode">
            <div class="container site-footer__inner">
                <a class="wordmark" href="#top" aria-label="Кофейня «Зёрна», к началу страницы">
                    <svg width="140" height="40" viewBox="0 0 364 104" aria-hidden="true" focusable="false">
                        <use href="#wordmark-art"/>
                    </svg>
                </a>
                <nav class="site-footer__nav" aria-label="Ссылки внизу страницы">
                    <a href="#menu">Меню</a>
                    <?php if ($catalogItems): ?><a href="#catalog">Каталог</a><?php endif; ?>
                    <a href="#visit">Контакты</a>
                    <a href="<?= escape($privacyUrl) ?>">Политика конфиденциальности</a>
                </nav>
                <p class="site-footer__details"><?= escape($contacts['short_address']) ?> · <?= escape($hours) ?></p>
            </div>
        </footer>
        <dialog class="cart" id="cart" data-cart aria-labelledby="cart-title">
            <div class="cart__content">
                <header class="cart__header">
                    <h2 id="cart-title">Корзина</h2>
                    <button class="button button--light cart__close" type="button" data-cart-close autofocus>Закрыть</button>
                </header>
                <p class="cart__feedback" data-cart-restore-notice role="status" hidden></p>
                <div data-cart-empty>
                    <h3>Корзина пока пуста</h3>
                    <p>Добавьте кофе, выпечку или десерт из меню.</p>
                    <a class="button" href="#menu" data-cart-menu>Перейти к меню</a>
                </div>
                <?php if (!$editor): ?>
                    <div data-cart-success hidden>
                        <h3 tabindex="-1" data-cart-success-title></h3>
                        <p>Администратор свяжется с вами, чтобы подтвердить доставку.</p>
                    </div>
                <?php endif; ?>
                <div data-cart-filled hidden>
                    <ul class="cart__items" data-cart-items></ul>
                    <div class="cart__totals" aria-live="polite">
                        <p class="cart__total">Сумма позиций <strong data-cart-total>0 ₽</strong></p>
                        <?php if (!$editor): ?>
                            <div data-cart-delivery-summary="<?= escape($deliveryFee) ?>">
                                <p class="cart__total">Доставка <strong><?= escape(rubles($deliveryFee)) ?></strong></p>
                                <p class="cart__total">Итого <strong data-cart-grand-total></strong></p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <a class="button button--link" href="#menu" data-cart-menu>Добавить ещё</a>
                    <form class="cart__form" method="post" <?= $editor ? 'data-demo-form' : 'action="/orders" data-delivery-form' ?> aria-describedby="cart-note">
                        <h3 class="cart__form-title">Данные для доставки</h3>
                        <div class="order-form__fields">
                            <div class="order-form__field">
                                <label for="cart-first-name">Имя</label>
                                <input id="cart-first-name" name="first_name" autocomplete="given-name" maxlength="80" required aria-describedby="cart-first-name-error">
                                <span class="cart__error" id="cart-first-name-error" data-delivery-error="first_name" hidden></span>
                            </div>
                            <div class="order-form__field">
                                <label for="cart-last-name">Фамилия</label>
                                <input id="cart-last-name" name="last_name" autocomplete="family-name" maxlength="80" required aria-describedby="cart-last-name-error">
                                <span class="cart__error" id="cart-last-name-error" data-delivery-error="last_name" hidden></span>
                            </div>
                            <div class="order-form__field">
                                <label for="cart-phone">Телефон</label>
                                <input id="cart-phone" name="phone" type="tel" autocomplete="tel" maxlength="32" placeholder="+7 (___) ___-__-__" required aria-describedby="cart-phone-error">
                                <span class="cart__error" id="cart-phone-error" data-delivery-error="phone" hidden></span>
                            </div>
                            <div class="order-form__field">
                                <label for="cart-email">Электронная почта</label>
                                <input id="cart-email" name="email" type="email" autocomplete="email" maxlength="254" required aria-describedby="cart-email-error">
                                <span class="cart__error" id="cart-email-error" data-delivery-error="email" hidden></span>
                            </div>
                            <div class="order-form__field order-form__field--wide">
                                <label for="cart-address">Адрес доставки</label>
                                <input id="cart-address" name="address" autocomplete="street-address" maxlength="300" placeholder="Улица, дом, квартира" required aria-describedby="cart-address-error">
                                <span class="cart__error" id="cart-address-error" data-delivery-error="address" hidden></span>
                            </div>
                            <label class="order-form__field order-form__field--wide">Комментарий
                                <textarea name="comment" rows="2" maxlength="500" placeholder="Необязательно" aria-describedby="cart-comment-error"></textarea>
                                <span class="cart__error" id="cart-comment-error" data-delivery-error="comment" hidden></span>
                            </label>
                        </div>
                        <div class="order-form__footer">
                            <div id="cart-note">
                                <?php if ($editor): ?>
                                    <p>Демонстрационная форма доставки.</p>
                                <?php else: ?>
                                    <p>Администратор подтвердит время доставки.</p>
                                    <p><a href="<?= escape($privacyUrl) ?>" target="_blank" rel="noopener noreferrer">Политика конфиденциальности</a></p>
                                <?php endif; ?>
                            </div>
                            <button class="button" type="submit" data-cart-submit disabled>Отправить заказ</button>
                        </div>
                        <p class="cart__feedback" data-cart-progress role="status"></p>
                        <p class="cart__feedback cart__error" data-cart-error role="alert" tabindex="-1"></p>
                    </form>
                </div>
            </div>
        </dialog>
        <template data-cart-row>
            <li class="cart__row">
                <div><strong data-cart-name></strong><span class="cart__unit" data-cart-unit></span><span class="cart__error" data-cart-row-notice hidden></span></div>
                <div class="cart__quantity">
                    <button class="button button--light" type="button" data-cart-step="-1">−</button>
                    <span data-cart-quantity></span>
                    <button class="button button--light" type="button" data-cart-step="1">+</button>
                    <button class="button button--light" type="button" data-cart-remove hidden>Убрать</button>
                </div>
                <strong class="cart__subtotal" data-cart-subtotal></strong>
            </li>
        </template>
    </div>
</body>
</html>
