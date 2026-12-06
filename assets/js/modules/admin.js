(() => {
    for (const showPassword of document.querySelectorAll('[data-show-password]')) {
        const password = document.getElementById(showPassword.getAttribute('aria-controls'));
        if (!password) continue;
        showPassword.hidden = false;
        showPassword.addEventListener('click', () => {
            const hide = password.type === 'text';
            password.type = hide ? 'password' : 'text';
            showPassword.textContent = hide ? 'Показать пароль' : 'Скрыть пароль';
        });
    }

    const subcategory = document.querySelector('[data-subcategory-name]');
    const choice = document.querySelector('[data-subcategory-choice]');
    if (subcategory && choice) {
        const category = document.querySelector('#category');
        const label = document.querySelector('[data-subcategory-label]');
        const help = document.querySelector('[data-subcategory-help]');
        const newOption = new Option('Новая подкатегория…');
        const updateMode = (create) => {
            subcategory.type = create ? 'text' : 'hidden';
            subcategory.required = create;
            if (create) choice.setAttribute('aria-label', 'Выбор подкатегории');
            else choice.removeAttribute('aria-label');
            label.htmlFor = create ? subcategory.id : choice.id;
            label.textContent = create ? 'Название новой подкатегории' : 'Подкатегория';
            help.textContent = create ? 'Введите название новой подкатегории.' : 'Выберите подкатегорию или оставьте позицию без неё.';
        };
        const updateChoices = (current) => {
            const list = document.getElementById(`subcategories-${category.value}`);
            const names = Array.from(list?.options ?? [], (option) => option.value);
            choice.replaceChildren(new Option('Без подкатегории', ''), ...names.map((name) => new Option(name, name)), newOption);
            const create = Boolean(subcategory.getAttribute('aria-invalid')) || (current !== '' && !names.includes(current));
            choice.selectedIndex = create ? choice.options.length - 1 : names.indexOf(current) + 1;
            subcategory.value = current;
            updateMode(create);
        };
        subcategory.removeAttribute('list');
        choice.hidden = false;
        updateChoices(subcategory.value);
        category.addEventListener('change', () => {
            subcategory.removeAttribute('aria-invalid');
            document.getElementById('subcategory-error')?.remove();
            subcategory.setAttribute('aria-describedby', 'subcategory-help');
            updateChoices('');
        });
        choice.addEventListener('change', () => {
            const create = choice.options[choice.selectedIndex] === newOption;
            subcategory.value = create ? '' : choice.value;
            updateMode(create);
            if (create) subcategory.focus();
        });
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
        form.addEventListener('submit', (event) => {
            if (event.submitter?.formTarget === '_blank') return;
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
