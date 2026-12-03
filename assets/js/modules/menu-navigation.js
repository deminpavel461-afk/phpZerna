(() => {
    for (const family of document.querySelectorAll('[data-menu-family]')) {
        const navigation = family.querySelector('[data-menu-subnav]');
        if (!navigation) continue;
        const links = [...navigation.querySelectorAll('a')];
        const groups = [...family.querySelectorAll('[data-menu-group]')];

        function selectGroup(id) {
            for (const group of groups) group.hidden = group.id !== id;
            for (const link of links) {
                if (link.hash === '#' + id) link.setAttribute('aria-current', 'true');
                else link.removeAttribute('aria-current');
            }
        }

        navigation.hidden = false;
        selectGroup(groups[0].id);
        navigation.addEventListener('click', (event) => {
            const link = event.target.closest('a');
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            selectGroup(link.hash.slice(1));
        });
    }

    const observer = new ResizeObserver((entries) => {
        const grids = new Set(entries.map(({ target }) => target.closest('[data-menu-grid]')));
        for (const grid of grids) {
            if (!grid.offsetWidth) continue;
            const gap = parseFloat(getComputedStyle(grid).rowGap) || 0;
            const height = grid.children[10].offsetTop - gap;
            if (height > 0) grid.style.setProperty('--menu-scroll-height', height + 'px');
        }
    });

    for (const grid of document.querySelectorAll('[data-menu-grid]')) {
        if (grid.children.length <= 10) continue;
        grid.classList.add('menu__grid--scroll');
        grid.tabIndex = 0;
        observer.observe(grid);
        for (const card of [...grid.children].slice(0, 11)) observer.observe(card);
    }
})();
