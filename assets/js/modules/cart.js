(() => {
    const cart = document.querySelector('[data-cart]');
    if (!cart) return;

    const count = document.querySelector('[data-cart-count]');
    const cartButton = count?.closest('[data-cart-open]');
    const closeButton = cart.querySelector('[data-cart-close]');
    const empty = cart.querySelector('[data-cart-empty]');
    const filled = cart.querySelector('[data-cart-filled]');
    const items = cart.querySelector('[data-cart-items]');
    const total = cart.querySelector('[data-cart-total]');
    const deliverySummary = cart.querySelector('[data-cart-delivery-summary]');
    const grandTotal = cart.querySelector('[data-cart-grand-total]');
    const minimumNotice = cart.querySelector('[data-cart-minimum]');
    const minimumSubtotal = Number(minimumNotice?.dataset.cartMinimum ?? 0);
    const template = document.querySelector('[data-cart-row]');
    const cards = [...document.querySelectorAll('[data-product]')];
    const form = cart.querySelector('[data-delivery-form]');
    const submit = cart.querySelector('[data-cart-submit]');
    const progress = cart.querySelector('[data-cart-progress]');
    const feedback = cart.querySelector('[data-cart-error]');
    const restoreNotice = cart.querySelector('[data-cart-restore-notice]');
    const success = cart.querySelector('[data-cart-success]');
    const successTitle = cart.querySelector('[data-cart-success-title]');
    const fieldErrors = [...cart.querySelectorAll('[data-delivery-error]')];
    const entries = new Map();
    const prices = new Map();
    const quantityLimit = 99;
    const lineLimit = 100;
    const storageKey = 'zerna.cart.v1';
    const rubles = new Intl.NumberFormat('ru-RU', {
        style: 'currency', currency: 'RUB', maximumFractionDigits: 0,
    });
    let opener;
    let attempt;
    let requestKey;
    let sending = false;

    function saveCart() {
        try {
            if (entries.size || requestKey) {
                const items = [...entries].map(([key, entry]) => [key, entry.quantity]);
                sessionStorage.setItem(storageKey, JSON.stringify({ items, requestKey }));
            } else {
                sessionStorage.removeItem(storageKey);
            }
        } catch {
            // The cart still works in memory if browser storage is unavailable.
        }
    }

    function restoreCart() {
        let saved;
        try {
            saved = JSON.parse(sessionStorage.getItem(storageKey));
        } catch {
            return;
        }
        if (!Array.isArray(saved?.items)) return;
        if (form && typeof saved.requestKey === 'string' && /^[a-f0-9]{32}$/.test(saved.requestKey)) {
            requestKey = saved.requestKey;
        }
        if (!saved.items.length) return;

        const products = new Map();
        for (const card of cards) {
            const select = card.querySelector('[data-product-volume]');
            for (const option of select ? select.options : [null]) {
                const product = getProduct(card, option);
                products.set(product.key, product);
            }
        }

        let unavailable = false;
        for (const line of saved.items.slice(0, lineLimit)) {
            if (!Array.isArray(line)) continue;
            const [key, quantity] = line;
            if (!Number.isInteger(quantity) || quantity < 1 || quantity > quantityLimit || entries.has(key)) continue;
            const product = products.get(key);
            if (product) {
                appendProduct(product).quantity = quantity;
            } else {
                unavailable = true;
            }
        }
        if (unavailable && restoreNotice) {
            restoreNotice.textContent = 'Некоторые позиции больше недоступны и убраны из корзины.';
            restoreNotice.hidden = false;
        }
        saveCart();
    }

    function updateSubmit(sum) {
        if (!form) return;
        const belowMinimum = sum < minimumSubtotal;
        submit.disabled = sending || !entries.size || (!attempt && belowMinimum)
            || [...entries.values()].some((entry) => entry.price === null);
        if (minimumNotice) {
            minimumNotice.hidden = !belowMinimum || !entries.size || Boolean(attempt);
            minimumNotice.textContent = belowMinimum
                ? "До минимальной суммы заказа не хватает " + rubles.format(minimumSubtotal - sum) + "." : "";
        }
        submit.textContent = attempt && !sending ? 'Повторить отправку' : 'Отправить заказ';
    }

    function updateTotals() {
        let quantity = 0;
        let sum = 0;
        for (const entry of entries.values()) {
            quantity += entry.quantity;
            if (entry.price !== null) sum += entry.price * entry.quantity;
            updateRow(entry);
        }
        count.textContent = quantity;
        cartButton?.classList.toggle('is-highlighted', quantity > 0);
        total.textContent = rubles.format(sum);
        if (deliverySummary) grandTotal.textContent = rubles.format(sum + Number(deliverySummary.dataset.cartDeliverySummary));
        empty.hidden = quantity > 0 || Boolean(success && !success.hidden);
        filled.hidden = quantity === 0;
        cards.forEach(updateCardQuantity);
        updateSubmit(sum);
    }

    function updateRow(entry) {
        entry.quantityNode.textContent = entry.quantity;
        const unavailable = entry.price === null;
        entry.unit.textContent = unavailable ? '' : rubles.format(entry.price) + ' / шт.';
        entry.subtotal.textContent = unavailable ? '' : rubles.format(entry.price * entry.quantity);
        entry.increase.disabled = Boolean(attempt) || entry.quantity >= quantityLimit;
        entry.decrease.disabled = Boolean(attempt);
        if (entry.remove) {
            entry.increase.hidden = entry.decrease.hidden = entry.quantityNode.hidden = unavailable;
            entry.remove.hidden = !unavailable;
            entry.remove.disabled = Boolean(attempt);
        }
    }

    function createEntry(product) {
        const { name } = product;
        const row = template.content.firstElementChild.cloneNode(true);
        const decrease = row.querySelector('[data-cart-step="-1"]');
        const increase = row.querySelector('[data-cart-step="1"]');
        const remove = row.querySelector('[data-cart-remove]');
        row.querySelector('[data-cart-name]').textContent = name;
        decrease.setAttribute('aria-label', `Уменьшить количество: ${name}`);
        increase.setAttribute('aria-label', `Увеличить количество: ${name}`);
        remove?.setAttribute('aria-label', `Убрать из корзины: ${name}`);
        return {
            ...product, row, increase, decrease, remove, quantity: 0,
            unit: row.querySelector('[data-cart-unit]'),
            notice: row.querySelector('[data-cart-row-notice]'),
            quantityNode: row.querySelector('[data-cart-quantity]'),
            subtotal: row.querySelector('[data-cart-subtotal]'),
        };
    }

    function getProduct(card, option = card.querySelector('[data-product-volume]')?.selectedOptions[0]) {
        const title = card.querySelector('[data-product-name]').textContent.trim();
        const id = Number(card.dataset.product);
        const volume = option ? Number(option.value) : null;
        const key = productKey(card.dataset.product, option?.value ?? null);
        const price = prices.has(key) ? prices.get(key)
            : Number(option?.dataset.price ?? card.querySelector('[data-product-price]').dataset.productPrice);
        const name = option ? `${title} · ${option.textContent}` : title;
        return { key, id, volume, name, price };
    }

    function productKey(id, volume) {
        return volume === null ? String(id) : `${id}:${volume}`;
    }

    function addVolumeChoices(select, index) {
        if (select.options.length < 2 || select.options.length > 3) return;

        const group = document.createElement('fieldset');
        group.className = 'menu__volumes';
        const legend = document.createElement('legend');
        legend.className = 'visually-hidden';
        legend.textContent = 'Объём напитка';
        group.append(legend);

        for (const option of select.options) {
            const label = document.createElement('label');
            label.className = 'menu__volume-option';
            const input = document.createElement('input');
            input.type = 'radio';
            input.name = `product-volume-${index}`;
            input.value = option.value;
            input.className = 'visually-hidden';
            input.dataset.volumeChoice = '';
            const caption = document.createElement('span');
            caption.textContent = option.textContent;
            label.append(input, caption);
            group.append(label);
        }

        select.parentElement.after(group);
        select.parentElement.classList.add('menu__volume--enhanced');
        group.addEventListener('change', (event) => {
            select.value = event.target.value;
            select.dispatchEvent(new Event('change'));
            if (!group.getClientRects().length) select.focus();
        });
    }

    function updateCardQuantity(card) {
        const { key, name, price, volume } = getProduct(card);
        for (const option of card.querySelectorAll('[data-volume-choice]')) {
            option.checked = Number(option.value) === volume;
        }
        const quantity = entries.get(key)?.quantity ?? 0;
        const subtract = card.querySelector('[data-cart-subtract]');
        const display = card.querySelector('[data-product-quantity]');
        const add = card.querySelector('[data-cart-add]');
        subtract.hidden = display.hidden = quantity === 0;
        display.textContent = quantity;
        subtract.setAttribute('aria-label', `Уменьшить количество: ${name}`);
        add.setAttribute('aria-label', quantity ? `Увеличить количество: ${name}` : `Добавить в корзину: ${name}`);
        add.classList.toggle('button--light', quantity > 0);
        add.disabled = Boolean(attempt) || price === null || quantity >= quantityLimit;
        subtract.disabled = Boolean(attempt) || price === null;
        if (prices.has(key) || card.querySelector('[data-product-volume]')) {
            card.querySelector('[data-product-price]').textContent = price === null ? 'Нет в наличии' : rubles.format(price);
        }
    }

    function setQuantity(key, entry, quantity) {
        entry.quantity = quantity;
        if (quantity === 0) {
            entries.delete(key);
            entry.row.remove();
        }
        updateTotals();
        saveCart();
    }

    function appendProduct(product) {
        const entry = createEntry(product);
        entries.set(product.key, entry);
        entry.row.dataset.cartKey = product.key;
        items.append(entry.row);
        return entry;
    }

    function addProduct(card) {
        const feedback = card.closest('section').querySelector('[data-cart-feedback]');
        const product = getProduct(card);
        const { key, name } = product;
        let entry = entries.get(key);
        if (!entry) {
            if (entries.size >= lineLimit) {
                feedback.textContent = `В заказе может быть до ${lineLimit} строк.`;
                return;
            }
            if (success) success.hidden = true;
            entry = appendProduct(product);
        }
        if (entry.quantity >= quantityLimit) {
            feedback.textContent = `В корзине уже ${quantityLimit} шт. этой позиции.`;
            return;
        }
        setQuantity(key, entry, entry.quantity + 1);
        feedback.textContent = `Добавлено: ${name} · ${entry.quantity} шт. в корзине.`;
    }

    for (const [index, card] of cards.entries()) {
        const volume = card.querySelector('[data-product-volume]');
        if (volume) {
            addVolumeChoices(volume, index);
            const updateVolume = () => updateCardQuantity(card);
            volume.addEventListener('change', () => {
                for (const matchingCard of cards) {
                    if (matchingCard.dataset.product !== card.dataset.product) continue;
                    const matchingVolume = matchingCard.querySelector('[data-product-volume]');
                    if (matchingVolume) {
                        matchingVolume.value = volume.value;
                        updateCardQuantity(matchingCard);
                    }
                }
            });
            window.addEventListener('pageshow', updateVolume);
            updateVolume();
        }
        const add = card.querySelector('[data-cart-add]');
        const subtract = card.querySelector('[data-cart-subtract]');
        add.addEventListener('click', () => {
            addProduct(card);
            if (add.disabled) subtract.focus({ preventScroll: true });
        });
        subtract.addEventListener('click', () => {
            const feedback = card.closest('section').querySelector('[data-cart-feedback]');
            const { key, name } = getProduct(card);
            const entry = entries.get(key);
            if (!entry) return;
            const quantity = entry.quantity - 1;
            setQuantity(key, entry, quantity);
            feedback.textContent = quantity ? `${name} · ${quantity} шт. в корзине.` : `Убрано из корзины: ${name}.`;
            if (quantity === 0) add.focus({ preventScroll: true });
        });
    }

    document.querySelectorAll('[data-cart-open], [data-cart-open-if-filled]').forEach((button) => {
        button.addEventListener('click', (event) => {
            if (button.hasAttribute('data-cart-open-if-filled') && !entries.size) return;
            event.preventDefault();
            opener = button;
            cart.showModal();
        });
    });

    closeButton.addEventListener('click', () => cart.close());
    cart.addEventListener('close', () => {
        opener?.focus({ preventScroll: true });
    });
    cart.querySelectorAll('[data-cart-menu]').forEach((link) => {
        link.addEventListener('click', () => cart.close());
    });

    items.addEventListener('click', (event) => {
        const button = event.target.closest('[data-cart-step], [data-cart-remove]');
        if (!button || attempt) return;
        const row = button.closest('[data-cart-key]');
        const entry = entries.get(row.dataset.cartKey);
        const nextQuantity = button.hasAttribute('data-cart-remove') ? 0 : entry.quantity + Number(button.dataset.cartStep);
        if (nextQuantity === 0) {
            const sibling = row.nextElementSibling || row.previousElementSibling;
            setQuantity(row.dataset.cartKey, entry, 0);
            const next = sibling?.querySelector('[data-cart-step="-1"]:not([hidden]), [data-cart-remove]:not([hidden])');
            (next || (!entries.size ? cart.querySelector('[data-cart-menu]') : null) || closeButton).focus();
            return;
        }
        setQuantity(row.dataset.cartKey, entry, nextQuantity);
        if (button.disabled) row.querySelector('[data-cart-step="-1"]').focus();
    });

    document.querySelectorAll('[data-demo-form]').forEach((form) => {
        form.addEventListener('submit', (event) => event.preventDefault());
    });

    function showFieldError(error, message = '') {
        const input = form.elements[error.dataset.deliveryError];
        error.textContent = message;
        error.hidden = !message;
        if (message) input.setAttribute('aria-invalid', 'true');
        else input.removeAttribute('aria-invalid');
        return input;
    }

    function applyMenuChanges(changes) {
        for (const { id, volume, price } of changes) {
            const key = productKey(id, volume);
            const entry = entries.get(key);
            if (!entry) continue;
            prices.set(key, price);
            entry.price = price;
            entry.notice.hidden = false;
            entry.notice.textContent = price === null ? 'Позиция недоступна. Уберите её из корзины.' : 'Цена обновилась.';
        }
    }

    function setAttemptState() {
        form.querySelectorAll('input, textarea').forEach((input) => {
            input.readOnly = Boolean(attempt);
        });
        progress.textContent = sending ? 'Отправляем заказ…' : '';
        updateTotals();
    }

    async function sendDelivery(event) {
        event.preventDefault();
        if (submit.disabled) return;
        let focusTarget = feedback;
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 12000);
        try {
            feedback.textContent = '';
            fieldErrors.forEach((error) => showFieldError(error));
            if (!attempt) {
                requestKey ??= Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) => byte.toString(16).padStart(2, '0')).join('');
                const fields = Object.fromEntries(new FormData(form));
                const items = [...entries.values()].map(({ id, volume, quantity, price }) => ({ id, volume, quantity, price }));
                attempt = JSON.stringify({ ...fields, request_key: requestKey, items });
                saveCart();
            }
            sending = true;
            setAttemptState();
            const response = await fetch(form.action, {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: attempt,
                signal: controller.signal,
            });
            const result = await response.json();
            if (response.ok && result.success && Number.isInteger(result.data?.number)) {
                attempt = undefined;
                requestKey = undefined;
                entries.clear();
                saveCart();
                items.replaceChildren();
                form.reset();
                successTitle.textContent = `Заказ №${result.data.number} получен`;
                success.hidden = false;
                if (restoreNotice) restoreNotice.hidden = true;
                focusTarget = successTitle;
            } else if (!response.ok && result.errors) {
                if (response.status < 500 && response.status !== 429) {
                    attempt = undefined;
                    requestKey = undefined;
                    saveCart();
                }
                applyMenuChanges(result.changes ?? []);
                for (const error of fieldErrors) {
                    const message = result.errors[error.dataset.deliveryError];
                    if (!message) continue;
                    const input = showFieldError(error, message);
                    if (focusTarget === feedback) focusTarget = input;
                }
                feedback.textContent = result.errors.form ?? result.errors.items ?? 'Проверьте поля заказа.';
            } else {
                throw new Error('Unexpected order response');
            }
        } catch {
            feedback.textContent = attempt
                ? 'Не удалось получить ответ. Нажмите «Повторить отправку», чтобы проверить этот заказ.'
                : 'Не удалось подготовить заказ к отправке. Попробуйте ещё раз.';
        } finally {
            window.clearTimeout(timeout);
            sending = false;
            setAttemptState();
            if (cart.open) focusTarget.focus();
        }
    }

    if (form) {
        form.addEventListener('submit', sendDelivery);
        form.addEventListener('input', (event) => {
            const error = fieldErrors.find((entry) => entry.dataset.deliveryError === event.target.name);
            if (error) showFieldError(error);
        });
    }
    restoreCart();
    updateTotals();
})();
