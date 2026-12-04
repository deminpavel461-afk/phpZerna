function setupAdminDrawer(drawer) {
    const compact = matchMedia('(width < 62rem)');
    const dialog = drawer.querySelector('[data-drawer-dialog]');
    const opener = drawer.querySelector('[data-drawer-open]');
    const home = drawer.querySelector('[data-drawer-home]');
    const content = drawer.querySelector('[data-drawer-content]');
    if (typeof dialog.showModal !== 'function') return;

    function updateLayout() {
        if (!compact.matches && dialog.open) dialog.close();
        home.hidden = compact.matches;
        opener.hidden = !compact.matches;
        if (!dialog.open) home.append(content);
    }

    opener.addEventListener('click', () => {
        opener.focus();
        dialog.append(content);
        dialog.showModal();
    });
    dialog.addEventListener('close', () => {
        home.append(content);
        if (compact.matches) opener.focus();
    });
    compact.addEventListener('change', updateLayout);
    updateLayout();
}

document.querySelectorAll('[data-admin-drawer]').forEach(setupAdminDrawer);
