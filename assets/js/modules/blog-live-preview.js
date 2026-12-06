(() => {
    const editor = document.querySelector('[data-blog-editor]');
    if (!editor) return;

    const form = editor.querySelector('[data-blog-form]');
    const previews = editor.querySelector('[data-blog-previews]');
    const jump = editor.querySelector('[data-blog-preview-link]');
    if (!form || !previews || !jump) return;

    const text = [...previews.querySelectorAll('[data-blog-value]')];
    const related = previews.querySelector('[data-blog-related]');
    const coverStatus = previews.querySelector('[data-blog-cover-status]');
    const covers = [...previews.querySelectorAll('[data-blog-cover]')].map((root) => ({
        root, image: root.querySelector('img'), canvas: root.querySelector('canvas'),
    }));
    const fields = form.elements;
    let coverRequest = 0;

    function updateText() {
        const category = fields.new_category.value.trim()
            || (fields.category.value ? fields.category.selectedOptions[0]?.textContent.trim() : '');
        const values = {
            title: fields.title.value.trim() || 'Без заголовка',
            summary: fields.summary.value.trim(),
            intro: fields.intro.value.trim(),
            heading: fields.heading.value.trim(),
            body: fields.body.value.trim(),
            category,
            articleLabel: [category, fields.topic.value.trim()].filter(Boolean).join(' · '),
            related: fields.related.selectedOptions[0]?.hasAttribute('data-blog-published')
                ? fields.related.selectedOptions[0].textContent.trim() : '',
        };
        for (const node of text) {
            const value = values[node.dataset.blogValue] ?? '';
            node.textContent = value;
            node.hidden = value === '';
        }
        related.hidden = !values.related;
        const alt = fields.alt.value.trim();
        for (const { image, canvas } of covers) {
            if (image) image.alt = alt;
            canvas.setAttribute('aria-label', alt || 'Обложка статьи');
        }
    }

    function showSavedCover() {
        for (const { root, image, canvas } of covers) {
            root.hidden = !image;
            if (image) image.hidden = false;
            canvas.hidden = true;
        }
    }

    async function updateCover() {
        const request = ++coverRequest;
        const file = fields.image.files[0];
        coverStatus.hidden = true;
        showSavedCover();
        if (!file) return;
        try {
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 8 * 1024 * 1024) {
                throw new Error('Unsupported image');
            }
            const bitmap = await createImageBitmap(file);
            try {
                if (request !== coverRequest) return;
                const scale = Math.min(1, 960 / Math.max(bitmap.width, bitmap.height));
                for (const { root, image, canvas } of covers) {
                    canvas.width = Math.max(1, Math.round(bitmap.width * scale));
                    canvas.height = Math.max(1, Math.round(bitmap.height * scale));
                    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
                    if (image) image.hidden = true;
                    canvas.hidden = false;
                    root.hidden = false;
                }
            } finally {
                bitmap.close();
            }
        } catch {
            if (request !== coverRequest) return;
            showSavedCover();
            coverStatus.textContent = 'Не удалось показать выбранную обложку. Укажите JPEG, PNG или WebP до 8 МБ.';
            coverStatus.hidden = false;
        }
    }

    form.addEventListener('input', updateText);
    form.addEventListener('change', updateText);
    fields.image.addEventListener('change', updateCover);
    updateText();
    updateCover();
    previews.hidden = false;
    jump.hidden = false;
})();
