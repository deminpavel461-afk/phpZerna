function enableMenuActions(menu) {
    const boxes = Array.from(menu.querySelectorAll('[data-menu-check]'));
    if (!boxes.length) return;

    const toolbar = menu.querySelector('[data-menu-selection]');
    const toggle = menu.querySelector('[data-menu-select]');
    const toggleLabel = toggle.querySelector('[data-menu-select-label]');
    const selectAll = menu.querySelector('[data-menu-select-all]');
    const remove = menu.querySelector('[data-menu-delete]');
    const count = menu.querySelector('[data-menu-count]');
    const status = menu.querySelector('[data-menu-status]');
    const dialog = menu.querySelector('[data-menu-confirm]');
    const dragHint = menu.querySelector('[data-menu-drag-hint]');
    const items = Array.from(menu.querySelectorAll('[data-menu-item]'));
    const destinations = Array.from(menu.querySelectorAll('[data-menu-destination]'));
    let selecting = false;
    let busy = false;
    let dragged = null;

    function updateSelection() {
        const checked = boxes.filter((box) => box.checked).length;
        count.textContent = selecting ? `Выбрано: ${checked} из ${boxes.length}` : '';
        selectAll.hidden = !selecting || checked === boxes.length;
        remove.disabled = busy || checked === 0;
    }

    function setSelection(active) {
        selecting = active;
        menu.classList.toggle('admin__menu-layout--selecting', active);
        toggleLabel.textContent = active ? 'Снять выделение' : 'Выделить';
        toggle.setAttribute('aria-expanded', String(active));
        remove.hidden = !active;
        for (const box of boxes) {
            box.hidden = !active;
            box.checked = false;
        }
        if (dragHint) {
            dragHint.hidden = active;
            for (const item of items) {
                item.draggable = !active;
                item.querySelector('[data-menu-grip]').hidden = active;
            }
        }
        updateSelection();
    }

    async function save(action, fields, progress, failure, onSuccess) {
        if (busy) return;
        busy = true;
        menu.setAttribute('aria-busy', 'true');
        for (const control of [toggle, selectAll, remove, ...boxes]) control.disabled = true;
        status.textContent = progress;
        try {
            const body = new URLSearchParams({ csrf: menu.dataset.csrf, ...fields });
            const response = await fetch(`/admin/menu/${action}`, { method: 'POST', body });
            if (response.status === 409) {
                status.textContent = 'Список изменился. Обновите страницу и повторите действие.';
            } else if (response.ok && (await response.json()).success) {
                onSuccess();
                return;
            } else {
                status.textContent = failure;
            }
        } catch {
            status.textContent = failure;
        }
        busy = false;
        menu.removeAttribute('aria-busy');
        for (const control of [toggle, selectAll, ...boxes]) control.disabled = false;
        updateSelection();
        if (selecting) remove.focus();
    }

    setSelection(false);
    toolbar.hidden = false;
    toggle.addEventListener('click', () => {
        if (dragged || menu.querySelector('.admin__item--dragging, [data-menu-reorder][aria-busy]')) return;
        setSelection(!selecting);
    });
    menu.addEventListener('change', (event) => {
        if (event.target.matches('[data-menu-check]')) updateSelection();
    });
    selectAll.addEventListener('click', () => {
        for (const box of boxes) box.checked = true;
        updateSelection();
        toggle.focus();
    });
    remove.addEventListener('click', () => {
        dialog.returnValue = '';
        dialog.querySelector('[data-menu-delete-count]').textContent = `Выбрано позиций: ${boxes.filter((box) => box.checked).length}.`;
        dialog.showModal();
    });
    dialog.addEventListener('close', () => {
        if (dialog.returnValue !== 'delete') return;
        const selection = boxes.filter((box) => box.checked).map((box) => {
            const row = box.closest('[data-menu-item]');
            return `${row.dataset.menuItem}:${row.dataset.revision}`;
        });
        save('delete', { category: menu.dataset.category, items: selection.join(',') }, 'Удаляем позиции…',
            'Не удалось подтвердить удаление. Обновите страницу и проверьте список.', () => location.reload());
    });

    if (!dragHint) return;

    function endDrag() {
        dragged?.classList.remove('admin__item--dragging');
        dragged = null;
        for (const link of destinations) link.classList.remove('admin__category--drop', 'admin__category--drop-active');
    }

    menu.addEventListener('dragstart', (event) => {
        const row = event.target.closest('[data-menu-item]');
        if (!row) return;
        if (busy || selecting) {
            event.preventDefault();
            return;
        }
        dragged = row;
        event.dataTransfer.setData('text/plain', row.dataset.menuItem);
        event.dataTransfer.effectAllowed = 'move';
        row.classList.add('admin__item--dragging');
        for (const link of destinations) link.classList.add('admin__category--drop');
    });
    menu.addEventListener('dragend', endDrag);
    for (const link of destinations) {
        link.addEventListener('dragover', (event) => {
            if (!dragged) return;
            event.preventDefault();
            event.dataTransfer.dropEffect = 'move';
            link.classList.add('admin__category--drop-active');
        });
        link.addEventListener('dragleave', () => link.classList.remove('admin__category--drop-active'));
        link.addEventListener('drop', (event) => {
            if (!dragged) return;
            event.preventDefault();
            const fields = { id: dragged.dataset.menuItem, revision: dragged.dataset.revision, category: link.dataset.menuDestination };
            const destination = new URL(link.href);
            destination.searchParams.set('group', '0');
            endDrag();
            save('move', fields, 'Перемещаем позицию…',
                'Не удалось подтвердить перенос. Обновите страницу и проверьте категорию позиции.', () => location.assign(destination.href));
        });
    }
}

document.querySelectorAll('[data-menu-actions]').forEach(enableMenuActions);
