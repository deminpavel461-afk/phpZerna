function enableListReorder(list) {
    const status = list.nextElementSibling;
    const rows = () => Array.from(list.children);
    const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)');
    let savedRows = rows();
    let dragged = null;
    let gesture = null;
    let ghost = null;
    let scrollFrame = null;
    let suppressClick = false;
    let busy = false;

    function updateControls() {
        rows().forEach((row) => {
            row.querySelector('[data-order-step="up"]').setAttribute('aria-disabled', String(busy || !row.previousElementSibling));
            row.querySelector('[data-order-step="down"]').setAttribute('aria-disabled', String(busy || !row.nextElementSibling));
        });
    }

    function moveRow(row, before) {
        if (row === before || row.nextElementSibling === before) return;
        if (reduceMotion.matches) {
            list.insertBefore(row, before);
            return;
        }
        const siblings = rows().filter((sibling) => sibling !== dragged);
        const previousTops = siblings.map((sibling) => sibling.getBoundingClientRect().top);
        list.insertBefore(row, before);
        siblings.forEach((sibling, index) => {
            sibling.getAnimations().forEach((animation) => animation.cancel());
            const distance = previousTops[index] - sibling.getBoundingClientRect().top;
            if (distance) {
                sibling.animate([{ transform: `translateY(${distance}px)` }, { transform: 'translateY(0)' }], { duration: 150, easing: 'ease-out' });
            }
        });
    }

    async function saveOrder() {
        const nextRows = rows();
        if (nextRows.every((row, index) => row === savedRows[index])) return;
        const rowIds = (orderedRows) => orderedRows.map((row) => row.dataset.orderId).join(',');
        const body = new URLSearchParams({
            csrf: list.dataset.csrf,
            previous: rowIds(savedRows), order: rowIds(nextRows),
        });
        if (list.hasAttribute('data-menu-reorder')) {
            body.set('category', list.dataset.category);
            body.set('group', list.dataset.group);
        }
        const focused = document.activeElement;
        busy = true;
        list.setAttribute('aria-busy', 'true');
        status.textContent = 'Сохраняем порядок…';
        updateControls();
        try {
            const response = await fetch(list.dataset.reorderUrl || '/admin/menu/reorder', { method: 'POST', body });
            if (!response.ok) throw new Error('Order was not confirmed');
            const result = await response.json();
            if (!result.success) throw new Error('Order was not confirmed');
            nextRows.forEach((row, index) => {
                const position = String(result.data?.positions?.[index] ?? index + 1);
                if (row.dataset.position === position) return;
                row.dataset.position = position;
                row.dataset.revision = String(BigInt(row.dataset.revision) + 1n);
                const label = row.querySelector('[data-order-position]');
                if (label) label.textContent = position;
            });
            savedRows = nextRows;
            status.textContent = 'Порядок сохранён.';
        } catch {
            list.append(...savedRows);
            status.textContent = 'Не удалось подтвердить сохранение. Обновите страницу перед повторной попыткой.';
            if (list.contains(focused)) focused.focus({ preventScroll: true });
        } finally {
            busy = false;
            list.removeAttribute('aria-busy');
            updateControls();
        }
    }

    list.classList.add('admin__items--reorderable');
    for (const row of savedRows) {
        row.querySelector('.admin__drag-grip').hidden = false;
        row.querySelector('.admin__item-order').hidden = false;
        row.querySelectorAll('[data-order-step]').forEach((button) => { button.disabled = false; });
    }
    updateControls();

    function startDrag() {
        dragged = gesture.row;
        const rect = dragged.getBoundingClientRect();
        gesture.offsetX = gesture.startX - rect.left;
        gesture.offsetY = gesture.startY - rect.top;
        ghost = dragged.cloneNode(true);
        ghost.removeAttribute('id');
        ghost.classList.add('admin__item--floating');
        ghost.setAttribute('aria-hidden', 'true');
        ghost.inert = true;
        ghost.style.width = `${rect.width}px`;
        document.body.append(ghost);
        dragged.classList.add('admin__item--dragging');
        list.setPointerCapture(gesture.id);
        status.textContent = '';
    }

    function renderDrag() {
        ghost.style.transform = `translate3d(${gesture.x - gesture.offsetX}px, ${gesture.y - gesture.offsetY}px, 0)`;
        const listBounds = list.getBoundingClientRect();
        if (gesture.x < listBounds.left || gesture.x > listBounds.right) return;
        const before = rows().find((row) => row !== dragged && gesture.y < listBounds.top + row.offsetTop + row.offsetHeight / 2);
        moveRow(dragged, before ?? null);
    }

    function scrollWhileDragging() {
        scrollFrame = null;
        if (!dragged) return;
        const speed = gesture.y < 56 ? -12 : gesture.y > window.innerHeight - 56 ? 12 : 0;
        if (!speed) return;
        const previousScroll = window.scrollY;
        window.scrollBy(0, speed);
        if (previousScroll !== window.scrollY) {
            renderDrag();
            scrollFrame = requestAnimationFrame(scrollWhileDragging);
        }
    }

    function finishDrag(commit) {
        if (dragged) {
            cancelAnimationFrame(scrollFrame);
            scrollFrame = null;
            if (list.hasPointerCapture(gesture.id)) list.releasePointerCapture(gesture.id);
            dragged.classList.remove('admin__item--dragging');
            ghost.remove();
            dragged = null;
            suppressClick = true;
            if (commit) saveOrder();
            else list.append(...savedRows);
        }
        gesture = null;
    }

    list.addEventListener('pointerdown', (event) => {
        suppressClick = false;
        if (busy || list.closest('.admin__menu-layout--selecting') || event.pointerType !== 'mouse' || event.button !== 0 || event.target.closest('button, input')) return;
        const row = event.target.closest('[data-order-id]');
        if (row) gesture = { row, id: event.pointerId, startX: event.clientX, startY: event.clientY };
    });
    list.addEventListener('dragstart', (event) => event.preventDefault());
    window.addEventListener('pointermove', (event) => {
        if (event.pointerId !== gesture?.id) return;
        if (!dragged && Math.hypot(event.clientX - gesture.startX, event.clientY - gesture.startY) < 5) return;
        if (!dragged) startDrag();
        gesture.x = event.clientX;
        gesture.y = event.clientY;
        event.preventDefault();
        renderDrag();
        if (scrollFrame === null) scrollFrame = requestAnimationFrame(scrollWhileDragging);
    });
    window.addEventListener('pointerup', (event) => {
        if (event.pointerId !== gesture?.id) return;
        const bounds = list.getBoundingClientRect();
        finishDrag(event.clientX >= bounds.left && event.clientX <= bounds.right && event.clientY >= bounds.top && event.clientY <= bounds.bottom);
    });
    window.addEventListener('pointercancel', (event) => {
        if (event.pointerId === gesture?.id) finishDrag(false);
    });
    window.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && dragged) finishDrag(false);
    });
    list.addEventListener('click', (event) => {
        if (suppressClick && event.detail) {
            event.preventDefault();
            event.stopImmediatePropagation();
            suppressClick = false;
        }
    }, true);
    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-order-step]');
        if (!button) return;
        event.preventDefault();
        if (button.getAttribute('aria-disabled') === 'true') return;
        const row = button.closest('[data-order-id]');
        const before = button.dataset.orderStep === 'up' ? row.previousElementSibling : row.nextElementSibling.nextElementSibling;
        moveRow(row, before);
        button.focus({ preventScroll: true });
        saveOrder();
    });
}

document.querySelectorAll('[data-menu-reorder], [data-blog-reorder]').forEach(enableListReorder);
