(() => {
    const showPassword = document.querySelector('[data-show-password]');
    if (showPassword) {
        const password = document.querySelector('#password');
        showPassword.hidden = false;
        showPassword.addEventListener('click', () => {
            const hide = password.type === 'text';
            password.type = hide ? 'password' : 'text';
            showPassword.textContent = hide ? 'Показать пароль' : 'Скрыть пароль';
        });
    }

    const subcategory = document.querySelector('#subcategory');
    if (subcategory) {
        const category = document.querySelector('#category');
        const updateSuggestions = () => subcategory.setAttribute('list', `subcategories-${category.value}`);
        category.addEventListener('change', updateSuggestions);
        updateSuggestions();
    }

    const batchPhotos = document.querySelector('#batch-photos');
    if (batchPhotos) {
        batchPhotos.addEventListener('change', () => {
            const files = Array.from(batchPhotos.files);
            const bytes = files.reduce((sum, file) => sum + file.size, 0);
            batchPhotos.setCustomValidity(files.length > 20 || bytes > 8 * 1024 * 1024
                ? 'Выберите до 20 фотографий общим размером до 8 МБ.'
                : '');
        });
    }

    const variants = document.querySelector('[data-variants]');
    if (variants) {
        const list = variants.querySelector('[data-variant-list]');
        const add = variants.querySelector('[data-add-variant]');
        const rowTemplate = list.firstElementChild.cloneNode(true);
        const updateControls = () => {
            add.hidden = list.children.length >= 12;
            list.querySelectorAll('[data-remove-variant]').forEach((button) => {
                button.hidden = false;
            });
        };
        add.addEventListener('click', () => {
            const row = rowTemplate.cloneNode(true);
            row.querySelectorAll('input').forEach((input) => { input.value = ''; });
            list.append(row);
            updateControls();
            row.querySelector('input').focus();
        });
        list.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-remove-variant]');
            if (!remove) return;
            const row = remove.closest('[data-variant-row]');
            const next = row.nextElementSibling || row.previousElementSibling;
            row.remove();
            updateControls();
            (next?.querySelector('input') || add).focus();
        });
        updateControls();
    }

    const cancelDialog = document.querySelector('[data-order-cancel-dialog]');
    if (cancelDialog && typeof cancelDialog.showModal === 'function') {
        const open = document.querySelector('[data-open-order-cancel]');
        open.addEventListener('click', (event) => {
            event.preventDefault();
            cancelDialog.showModal();
        });
        cancelDialog.querySelector('[data-close-order-cancel]').addEventListener('click', () => cancelDialog.close());
        cancelDialog.addEventListener('close', () => open.focus());
    }

    document.querySelectorAll('[data-admin-form]').forEach((form) => {
        const submit = form.querySelector('[type="submit"]');
        form.addEventListener('submit', () => {
            submit.disabled = true;
            form.setAttribute('aria-busy', 'true');
        });
        window.addEventListener('pageshow', () => {
            submit.disabled = false;
            form.removeAttribute('aria-busy');
        });
    });

    document.querySelector('[aria-invalid="true"]')?.focus();
})();
