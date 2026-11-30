(() => {
    const cart = document.querySelector('[data-cart]');
    if (!cart) return;

    const count = document.querySelector('[data-cart-count]');
    const closeButton = cart.querySelector('[data-cart-close]');
    const empty = cart.querySelector('[data-cart-empty]');
    const filled = cart.querySelector('[data-cart-filled]');
    const items = cart.querySelector('[data-cart-items]');
    const total = cart.querySelector('[data-cart-total]');
    const template = document.querySelector('[data-cart-row]');
    const methods = [...cart.querySelectorAll('[name="cart-method"]')];
    const fields = [...cart.querySelectorAll('[data-cart-field]')];
    const cards = [...document.querySelectorAll('[data-product]')];
    const entries = new Map();
    const quantityLimit = 99;
    const rubles = new Intl.NumberFormat('ru-RU', {
        style: 'currency', currency: 'RUB', maximumFractionDigits: 0,
    });
    let opener;

    function updateMethod() {
        const method = methods.find((radio) => radio.checked).value;
        for (const field of fields) {
            field.hidden = field.dataset.cartField !== method;
            field.querySelector('input').disabled = field.hidden;
        }
    }

    function updateTotals() {
        let quantity = 0;
        let sum = 0;
        for (const entry of entries.values()) {
            quantity += entry.quantity;
            sum += entry.price * entry.quantity;
        }
        count.textContent = quantity;
        total.textContent = rubles.format(sum);
        empty.hidden = quantity > 0;
        filled.hidden = quantity === 0;
        cards.forEach(updateCardQuantity);
    }

    function updateRow(entry) {
        entry.quantityNode.textContent = entry.quantity;
        entry.subtotal.textContent = rubles.format(entry.price * entry.quantity);
        entry.increase.disabled = entry.quantity >= quantityLimit;
    }

    function createEntry(name, price) {
        const row = template.content.firstElementChild.cloneNode(true);
        const decrease = row.querySelector('[data-cart-step="-1"]');
        const increase = row.querySelector('[data-cart-step="1"]');
        row.querySelector('[data-cart-name]').textContent = name;
        row.querySelector('[data-cart-unit]').textContent = rubles.format(price) + ' / шт.';
        decrease.setAttribute('aria-label', `Уменьшить количество: ${name}`);
        increase.setAttribute('aria-label', `Увеличить количество: ${name}`);
        return {
            name, price, row, increase, quantity: 0,
            quantityNode: row.querySelector('[data-cart-quantity]'),
            subtotal: row.querySelector('[data-cart-subtotal]'),
        };
    }

    function getProduct(card) {
        const option = card.querySelector('[data-product-volume]')?.selectedOptions[0];
        const price = Number(option?.dataset.price ?? card.querySelector('[data-product-price]').dataset.productPrice);
        const title = card.querySelector('[data-product-name]').textContent.trim();
        const key = option ? `${card.dataset.product}:${option.value}` : card.dataset.product;
        const name = option ? `${title} · ${option.textContent}` : title;
        return { key, name, price };
    }

    function updateCardQuantity(card) {
        const { key, name } = getProduct(card);
        const quantity = entries.get(key)?.quantity ?? 0;
        const subtract = card.querySelector('[data-cart-subtract]');
        const display = card.querySelector('[data-product-quantity]');
        const add = card.querySelector('[data-cart-add]');
        subtract.hidden = display.hidden = quantity === 0;
        display.textContent = quantity;
        subtract.setAttribute('aria-label', `Уменьшить количество: ${name}`);
        add.setAttribute('aria-label', quantity ? `Увеличить количество: ${name}` : `Добавить в корзину: ${name}`);
        add.classList.toggle('button--light', quantity > 0);
        add.disabled = quantity >= quantityLimit;
    }

    function setQuantity(key, entry, quantity) {
        entry.quantity = quantity;
        if (quantity === 0) {
            entries.delete(key);
            entry.row.remove();
        } else {
            updateRow(entry);
        }
        updateTotals();
    }

    function addProduct(card) {
        const feedback = card.closest('section').querySelector('[data-cart-feedback]');
        const { key, name, price } = getProduct(card);
        let entry = entries.get(key);
        if (!entry) {
            entry = createEntry(name, price);
            entries.set(key, entry);
            entry.row.dataset.cartKey = key;
            items.append(entry.row);
        }
        if (entry.quantity >= quantityLimit) {
            feedback.textContent = `В корзине уже ${quantityLimit} шт. этой позиции.`;
            return;
        }
        setQuantity(key, entry, entry.quantity + 1);
        feedback.textContent = `Добавлено: ${name} · ${entry.quantity} шт. в корзине.`;
    }

    for (const card of cards) {
        const volume = card.querySelector('[data-product-volume]');
        if (volume) {
            const price = card.querySelector('[data-product-price]');
            const updateVolume = () => {
                price.textContent = rubles.format(Number(volume.selectedOptions[0].dataset.price));
                updateCardQuantity(card);
            };
            volume.addEventListener('change', updateVolume);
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

    document.querySelectorAll('[data-cart-open]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            opener = button;
            if (button.dataset.cartOpen === 'delivery') {
                methods.find((radio) => radio.value === 'delivery').checked = true;
            }
            updateMethod();
            cart.showModal();
        });
    });

    closeButton.addEventListener('click', () => cart.close());
    cart.addEventListener('close', () => {
        opener?.focus({ preventScroll: true });
    });
    cart.querySelector('[data-cart-menu]').addEventListener('click', () => cart.close());
    methods.forEach((radio) => radio.addEventListener('change', updateMethod));

    items.addEventListener('click', (event) => {
        const button = event.target.closest('[data-cart-step]');
        if (!button) return;
        const row = button.closest('[data-cart-key]');
        const entry = entries.get(row.dataset.cartKey);
        const nextQuantity = entry.quantity + Number(button.dataset.cartStep);
        if (nextQuantity === 0) {
            const sibling = row.nextElementSibling || row.previousElementSibling;
            setQuantity(row.dataset.cartKey, entry, 0);
            (sibling?.querySelector('[data-cart-step="-1"]') || cart.querySelector('[data-cart-menu]')).focus();
            return;
        }
        setQuantity(row.dataset.cartKey, entry, nextQuantity);
        if (button.disabled) row.querySelector('[data-cart-step="-1"]').focus();
    });

    document.querySelectorAll('[data-demo-form]').forEach((form) => {
        form.addEventListener('submit', (event) => event.preventDefault());
    });
    updateMethod();
    updateTotals();
})();
