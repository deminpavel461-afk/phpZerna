(() => {
    const header = document.querySelector('[data-site-header]');
    const navigation = header?.querySelector('[data-section-nav]');
    if (!navigation) return;

    const toggle = header.querySelector('[data-nav-toggle]');
    if (toggle) {
        toggle.hidden = false;
        const closeNavigation = () => toggle.setAttribute('aria-expanded', 'false');
        toggle.addEventListener('click', () => {
            toggle.setAttribute('aria-expanded', String(toggle.getAttribute('aria-expanded') !== 'true'));
        });
        navigation.addEventListener('click', (event) => {
            if (event.target.closest('a')) closeNavigation();
        });
        header.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
                closeNavigation();
                toggle.focus();
            }
        });
    }

    const cartHome = document.querySelector('[data-cart-home]');
    const cartDock = header.querySelector('[data-cart-dock]');
    const cartButton = cartHome?.querySelector('[data-cart-open]');
    const root = document.documentElement;
    const destinations = Array.from(navigation.querySelectorAll('a[href^="#"]'), (link) => ({
        link,
        section: document.getElementById(link.hash.slice(1)),
    })).filter(({ section }) => section);
    let currentLink;
    let frame = null;
    let scrollOffset;

    function updateCurrentSection() {
        frame = null;
        if (cartButton && cartDock) {
            const destination = cartHome.getBoundingClientRect().top <= header.getBoundingClientRect().bottom
                ? cartDock : cartHome;
            if (cartButton.parentElement !== destination) {
                const focused = document.activeElement === cartButton;
                destination.append(cartButton);
                if (focused) cartButton.focus({ preventScroll: true });
            }
        }
        // Match the landing position of native anchor links, with room for subpixel rounding.
        const readingLine = Math.max(scrollOffset, header.getBoundingClientRect().bottom) + 1;
        const current = destinations.find(({ section }) => {
            const { top, bottom } = section.getBoundingClientRect();
            return top <= readingLine && bottom > readingLine;
        });
        const last = destinations[destinations.length - 1];
        const atPageEnd = window.scrollY > 0 && root.scrollHeight - root.clientHeight - window.scrollY <= 1;
        const target = atPageEnd && last?.link.getClientRects().length ? last : current;
        const link = target?.link.getClientRects().length ? target.link : undefined;
        if (link === currentLink) return;

        currentLink?.removeAttribute('aria-current');
        link?.setAttribute('aria-current', 'location');
        currentLink = link;
    }

    function scheduleUpdate() {
        if (frame === null) frame = window.requestAnimationFrame(updateCurrentSection);
    }

    function updateHeaderHeight() {
        const height = Math.ceil(header.getBoundingClientRect().height);
        root.style.setProperty('--sticky-header-height', `${height}px`);
        scrollOffset = parseFloat(window.getComputedStyle(root).scrollPaddingBlockStart) || height;
        scheduleUpdate();
    }

    updateHeaderHeight();
    new ResizeObserver(updateHeaderHeight).observe(header);
    new ResizeObserver(scheduleUpdate).observe(document.body);
    window.addEventListener('scroll', scheduleUpdate, { passive: true });
    window.addEventListener('resize', updateHeaderHeight);
    window.addEventListener('pageshow', scheduleUpdate);
})();
