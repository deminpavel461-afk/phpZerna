(() => {
    const carousel = document.querySelector('[data-reviews-carousel]');
    if (!carousel) return;

    const slides = Array.from(carousel.querySelectorAll('[data-review]'));
    const controls = carousel.querySelector('[data-review-controls]');
    if (slides.length < 2 || !controls) return;

    const status = carousel.querySelector('[data-review-status]');
    const pagination = carousel.querySelector('[data-review-pagination]');
    const previous = controls.querySelector('[data-review-previous]');
    const next = controls.querySelector('[data-review-next]');
    if (!status || !pagination || !previous || !next) return;

    const desktop = window.matchMedia('(min-width: 54rem)');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const canAnimate = typeof slides[0].animate === 'function';
    const grid = carousel.querySelector('[data-reviews-grid]');
    if (!grid) return;
    let current = 0;
    let leaving = null;
    let animations = [];
    const dots = slides.map((slide, index) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'reviews__dot';
        button.setAttribute('aria-label', 'Отзыв ' + (index + 1) + ' из ' + slides.length + ': ' + slide.querySelector('[data-review-author]').textContent.trim());
        button.addEventListener('click', () => {
            if (index === current) return;
            resetMotion();
            current = index;
            showCurrent();
            updateStatus();
        });
        pagination.append(button);
        return button;
    });

    function wrap(index) {
        return (index + slides.length) % slides.length;
    }

    function showCurrent() {
        const wide = desktop.matches && slides.length >= 3;
        carousel.classList.toggle('reviews__carousel--wide', wide);
        slides.forEach((slide, index) => {
            if (slide === leaving) return;
            const active = index === current;
            const left = wide && index === wrap(current - 1);
            const right = wide && index === wrap(current + 1);
            slide.hidden = !(active || left || right);
            slide.classList.toggle('reviews__card--current', active);
            slide.classList.toggle('reviews__card--previous', left);
            slide.classList.toggle('reviews__card--next', right);
        });
    }

    function hideLeaving() {
        if (!leaving) return;
        leaving.hidden = true;
        leaving.inert = false;
        leaving.removeAttribute('aria-hidden');
        leaving.classList.remove('is-leaving', 'reviews__card--current', 'reviews__card--previous', 'reviews__card--next');
        leaving = null;
    }

    function resetMotion() {
        animations.forEach((animation) => animation.cancel());
        animations = [];
        hideLeaving();
        showCurrent();
    }

    function measureHeight() {
        resetMotion();
        grid.style.minHeight = '';
        const original = current;
        let height = 0;
        slides.forEach((slide, index) => {
            current = index;
            showCurrent();
            height = Math.max(height, grid.getBoundingClientRect().height);
        });
        current = original;
        showCurrent();
        grid.style.minHeight = Math.ceil(height) + 'px';
    }

    function animateStep(direction, before) {
        const wide = desktop.matches && slides.length >= 3;
        const oldCurrent = current;
        const outgoing = slides[wide ? wrap(oldCurrent - direction) : oldCurrent];

        current = wrap(oldCurrent + direction);
        if (!wide || slides.length > 3) {
            leaving = outgoing;
            leaving.classList.add('is-leaving');
            leaving.setAttribute('aria-hidden', 'true');
            leaving.inert = true;
        }
        showCurrent();

        const duration = 420;
        const options = { duration, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' };
        const distance = direction * (wide ? carousel.clientWidth * 0.3 : carousel.clientWidth * 0.65);
        slides.filter((slide) => !slide.hidden).forEach((slide) => {
            const first = before.get(slide);
            const last = slide.getBoundingClientRect();
            let start = { transform: 'translateX(' + distance + 'px)', opacity: 0 };
            let end = { transform: 'none', opacity: 1 };

            // The wrapping card enters from the outside edge instead of crossing the center.
            if (first && (slide !== outgoing || slide === leaving)) {
                const { bounds, opacity } = first;
                const x = bounds.left + bounds.width / 2 - last.left - last.width / 2;
                const y = bounds.top + bounds.height / 2 - last.top - last.height / 2;
                const scale = bounds.width / last.width;
                start = { transform: 'translate(' + x + 'px, ' + y + 'px) scale(' + scale + ')', opacity };
            }
            if (slide === leaving) {
                end = { transform: 'translateX(' + -distance + 'px)', opacity: 0 };
            }

            const animation = slide.animate([start, end], options);
            animations.push(animation);
            if (slide === leaving) {
                animation.addEventListener('finish', () => {
                    if (animations.includes(animation)) hideLeaving();
                }, { once: true });
            }
        });
    }

    function updateStatus() {
        const author = slides[current].querySelector('[data-review-author]').textContent.trim();
        status.textContent = 'Отзыв ' + (current + 1) + ' из ' + slides.length + '. ' + author;
        dots.forEach((dot, index) => {
            if (index === current) dot.setAttribute('aria-current', 'true');
            else dot.removeAttribute('aria-current');
        });
    }

    function step(direction) {
        if (canAnimate && !reducedMotion.matches) {
            const before = new Map(slides.filter((slide) => !slide.hidden && slide !== leaving)
                .map((slide) => [slide, { bounds: slide.getBoundingClientRect(), opacity: Number(getComputedStyle(slide).opacity) }]));
            resetMotion();
            animateStep(direction, before);
        } else {
            resetMotion();
            current = wrap(current + direction);
            showCurrent();
        }
        updateStatus();
    }

    previous.addEventListener('click', () => step(-1));
    next.addEventListener('click', () => step(1));
    carousel.addEventListener('keydown', (event) => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        step(event.key === 'ArrowLeft' ? -1 : 1);
    });
    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(measureHeight, 100);
    });
    reducedMotion.addEventListener('change', resetMotion);
    showCurrent();
    measureHeight();
    if (document.fonts) document.fonts.ready.then(measureHeight);
    controls.hidden = false;
    updateStatus();
    pagination.hidden = false;
})();
