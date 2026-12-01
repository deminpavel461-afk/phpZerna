(() => {
    const toolbar = document.querySelector('[data-landing-editor]');
    if (!toolbar) return;

    const page = document.querySelector('.page');
    const fields = Array.from(page.querySelectorAll('[data-landing-text]'));
    const byKey = new Map(fields.map((field) => [field.dataset.landingText, field]));
    const published = new Map(fields.map((field) => [field, field.textContent]));
    const previewButton = toolbar.querySelector('[data-editor-preview]');
    const resetButton = toolbar.querySelector('[data-editor-reset]');
    const publishButton = toolbar.querySelector('[data-editor-publish]');
    const restoreButton = toolbar.querySelector('[data-editor-restore]');
    const reopenLink = toolbar.querySelector('[data-editor-reopen]');
    const status = toolbar.querySelector('[data-editor-status]');
    const dialog = toolbar.querySelector('[data-editor-dialog]');
    const exitLink = toolbar.querySelector('[data-editor-exit]');
    let revision = toolbar.dataset.revision;
    let preview = false;
    let busy = false;
    let needsReopen = false;
    let selected = null;
    let discardAndExit = false;

    const text = (field) => field.textContent.replace(/[\t\r\n\u2028\u2029]+/g, ' ').trim();
    const dirty = () => fields.filter((field) => text(field) !== published.get(field));

    function announce(message) {
        if (status.textContent !== message) status.textContent = message;
    }

    function updateControls() {
        const hasChanges = dirty().length > 0;
        publishButton.disabled = busy || needsReopen || revision === '' || !hasChanges;
        resetButton.disabled = busy || !hasChanges;
        previewButton.disabled = busy;
        restoreButton.hidden = preview || selected === null || text(selected) === selected.dataset.default;
        restoreButton.disabled = busy;
        if (selected) restoreButton.setAttribute('aria-label', 'Вернуть исходный текст. ' + selected.dataset.label);
        for (const field of fields) {
            field.toggleAttribute('data-changed', text(field) !== published.get(field));
        }
    }

    function setPreview(active) {
        preview = active;
        previewButton.setAttribute('aria-pressed', String(active));
        for (const field of fields) {
            if (active || busy) {
                field.removeAttribute('contenteditable');
                field.removeAttribute('tabindex');
                field.removeAttribute('role');
                field.removeAttribute('aria-label');
            } else {
                field.contentEditable = 'plaintext-only';
                field.tabIndex = 0;
                field.setAttribute('role', 'textbox');
                field.setAttribute('aria-label', field.dataset.label);
            }
        }
        updateControls();
    }

    function clearError(field) {
        field.removeAttribute('aria-invalid');
        field.removeAttribute('aria-describedby');
    }

    function showError(field, message) {
        if (preview) setPreview(false);
        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', status.id);
        announce(field.dataset.label + '. ' + message);
        field.focus({ preventScroll: true });
        field.scrollIntoView({ block: 'center' });
    }

    function requestDiscard(exit) {
        discardAndExit = exit;
        dialog.returnValue = '';
        dialog.querySelector('[data-editor-dialog-title]').textContent = exit ? 'Выйти без публикации?' : 'Сбросить правки?';
        dialog.querySelector('[data-editor-dialog-description]').textContent = 'Неопубликованные правки будут удалены.';
        dialog.querySelector('[data-editor-confirm]').textContent = exit ? 'Выйти' : 'Сбросить';
        dialog.showModal();
    }

    async function publish() {
        if (publishButton.disabled) return;
        const changed = dirty();
        for (const field of changed) {
            const value = text(field);
            const limit = Number(field.dataset.limit);
            if (!value || Array.from(value).length > limit) {
                showError(field, 'Введите от 1 до ' + limit + ' символов.');
                return;
            }
        }
        const changes = Object.fromEntries(changed.map((field) => [field.dataset.landingText, text(field)]));
        busy = true;
        setPreview(preview);
        announce('Публикуем изменения…');
        let fieldError;
        try {
            const body = new URLSearchParams({ csrf: toolbar.dataset.csrf, revision, changes: JSON.stringify(changes) });
            const response = await fetch('/admin/landing', { method: 'POST', body });
            if (response.status === 409 || response.status === 401 || response.status === 403) {
                needsReopen = true;
                reopenLink.hidden = false;
                announce(response.status === 409
                    ? 'На сайте уже опубликовали другие правки. Откройте актуальную версию в новой вкладке. Ваш текст остался здесь.'
                    : 'Срок действия сеанса истёк. Войдите в админку в новой вкладке. Ваш текст остался здесь.');
            } else if (response.status === 422) {
                const result = await response.json();
                fieldError = Object.entries(result.fields ?? {})[0];
                if (!fieldError) announce('Не удалось проверить правки. Откройте актуальную версию редактора.');
                reopenLink.hidden = Boolean(fieldError);
            } else {
                if (!response.ok) throw new Error('Publication failed');
                const result = await response.json();
                revision = String(result.revision);
                for (const [key, value] of Object.entries(result.changes)) {
                    const field = byKey.get(key);
                    published.set(field, value);
                    field.textContent = value;
                    clearError(field);
                }
                announce('Изменения опубликованы.');
            }
        } catch {
            announce('Не удалось подтвердить публикацию. Правки остались на странице. Попробуйте снова.');
        } finally {
            busy = false;
            setPreview(preview);
        }
        if (fieldError) showError(byKey.get(fieldError[0]), fieldError[1]);
    }

    for (const field of fields) {
        field.addEventListener('focus', () => {
            selected = field;
            updateControls();
            if (field.getBoundingClientRect().top < toolbar.getBoundingClientRect().bottom) {
                field.scrollIntoView({ block: 'center' });
            }
        });
        field.addEventListener('input', () => {
            clearError(field);
            updateControls();
            if (!needsReopen && revision !== '') {
                const count = dirty().length;
                announce(count ? 'Фрагментов с правками: ' + count + '.' : 'Все тексты совпадают с опубликованной версией.');
            }
        });
        field.addEventListener('blur', () => {
            const normalized = text(field);
            if (normalized !== field.textContent) field.textContent = normalized;
        });
        field.addEventListener('beforeinput', (event) => {
            if (event.inputType === 'insertParagraph' || event.inputType === 'insertLineBreak') event.preventDefault();
        });
        field.addEventListener('drop', (event) => event.preventDefault());
    }

    for (const link of page.querySelectorAll('a[href]:not([href^="#"]), a[data-cart-open]')) {
        link.removeAttribute('href');
        link.setAttribute('aria-disabled', 'true');
    }
    for (const button of page.querySelectorAll('button[data-cart-open], button[data-cart-add], button[data-cart-subtract]')) {
        button.setAttribute('aria-disabled', 'true');
        button.tabIndex = -1;
    }
    page.addEventListener('submit', (event) => event.preventDefault());

    previewButton.addEventListener('click', () => setPreview(!preview));
    resetButton.addEventListener('click', () => requestDiscard(false));
    publishButton.addEventListener('click', publish);
    restoreButton.addEventListener('click', () => {
        selected.textContent = selected.dataset.default;
        selected.dispatchEvent(new Event('input'));
        selected.focus();
    });
    exitLink.addEventListener('click', (event) => {
        if (!dirty().length) return;
        event.preventDefault();
        if (!busy) requestDiscard(true);
    });
    dialog.addEventListener('close', () => {
        if (dialog.returnValue !== 'discard') return;
        for (const field of fields) {
            field.textContent = published.get(field);
            clearError(field);
        }
        if (discardAndExit) location.assign(exitLink.href);
        else {
            updateControls();
            previewButton.focus();
            announce('Неопубликованные правки сброшены.');
        }
    });
    window.addEventListener('beforeunload', (event) => {
        if (dirty().length) {
            event.preventDefault();
            event.returnValue = true;
        }
    });

    new ResizeObserver(() => {
        document.documentElement.style.setProperty('--sticky-header-height', toolbar.offsetHeight + 'px');
    }).observe(toolbar);
    setPreview(false);
})();
