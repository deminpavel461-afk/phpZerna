# Стиль кода — JS

## Назначение

Этот файл задаёт правила JavaScript в проекте.
Цель — простой, модульный, читаемый и предсказуемый JS-код как при ручной разработке, так и при разработке с ИИ.

## Стек

- Нативный JavaScript (ES2020+)
- Отдельные скрипты с `defer` и локальной областью видимости
- Без jQuery
- Без React / Vue / Angular и любых фронтенд-фреймворков
- Без TypeScript
- Без сборщиков (никаких Webpack / Vite / Babel) — если их не добавят явно позже
- Без инлайн-JS в HTML (`onclick`, `onchange` и т. п.)
- Исключение для внешней библиотеки: CodeMirror 6 (редактор кода в блоке «Код») — один готовый файл `assets/js/vendor/codemirror/codemirror.js`, загружается через `import()` только на страницах, где он нужен; если он не загрузился, остаётся обычная textarea

---

## Структура файлов

Код лежит в `assets/js/modules/`, по одному файлу на функциональность.
Например, `cart.js` отвечает за корзину, а `landing-editor.js` за правки лендинга.
PHP-шаблон подключает скрипты только на нужных страницах. `defer` позволяет
обращаться к DOM при запуске файла. Оборачивай скрипт в IIFE или используй другую
локальную область видимости. Проверяй наличие DOM-элементов перед инициализацией.

## Сборка

PHP-сайт загружает скрипты из `assets/js/modules/`. Для файлов, подключённых
через `versionedAsset()`, версия URL зависит от времени изменения файла.

Для статического демо `node tools/build-dist.cjs` берёт локальные скрипты
с `defer` из `index.html`, объединяет их в `dist/assets/js/main.js` и
проверяет синтаксис. Эти скрипты должны оставаться совместимыми с обычной
загрузкой без `type="module"`. Подробности есть в [правилах публикации](../deployment.md).

## Структура модуля

```js
(() => {
    const panel = document.querySelector('[data-example-panel]');
    if (!panel) return;

    const button = panel.querySelector('[data-example-toggle]');
    const content = panel.querySelector('[data-example-content]');
    if (!button || !content) return;

    button.addEventListener('click', () => {
        content.hidden = !content.hidden;
        button.setAttribute('aria-expanded', String(!content.hidden));
    });
})();
```

---

## Именование

### Файлы

- `kebab-case` для всех имён файлов: `modal.js`, `file-upload.js`, `editor-init.js`

### Переменные и функции

- `camelCase` для переменных и функций
- Имя ясно говорит, что хранит переменная или что делает функция
- Никаких случайных сокращений

Хорошо:

```js
const modalTrigger = document.querySelector('[data-modal]');
function openModal(id) { ... }
function closeModal(modal) { ... }
function trapFocus(container) { ... }
```

Плохо:

```js
const el = document.querySelector('[data-modal]');
function handle(x) { ... }
function run() { ... }
function process() { ... }
```

### Константы

- `UPPER_SNAKE_CASE` для настоящих констант (значений, которые никогда не меняются):

```js
const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5MB
const ALLOWED_TYPES = ['image/jpeg', 'image/png'];
```

### Data-атрибуты как JS-хуки

- Элементы из JS находим по атрибутам `data-*` — классы оформления как JS-хуки не используем:

```html
<button class="btn btn--primary" data-modal="login">Войти</button>
```

```js
document.querySelectorAll('[data-modal]'); // правильно
document.querySelectorAll('.btn--primary'); // неправильно — класс оформления как JS-хук
```

---

## Функции

Правила:

- Одна функция — одна ответственность
- Функции короткие и сфокусированные
- Ранний возврат вместо глубокой вложенности
- Передавать только нужные аргументы
- Возвращать предсказуемый результат
- По возможности избегать побочных эффектов внутри функций

Хорошо:

```js
function getFormData(form) {
	return new FormData(form);
}

function showError(field, message) {
	const error = document.getElementById(field.dataset.errorId);
	if (!error) return;
	error.textContent = message;
	field.setAttribute('aria-invalid', 'true');
}

function clearError(field) {
	const error = document.getElementById(field.dataset.errorId);
	if (!error) return;
	error.textContent = '';
	field.removeAttribute('aria-invalid');
}
```

Плохо:

```js
function handleEverything(e) {
	// 80 строк вперемешку: валидация, DOM, fetch и состояние
}
```

---

## Работа с DOM

Правила:

- Элемент ищем один раз и сохраняем в переменную — не запрашиваем один и тот же элемент повторно
- Перед работой с элементом всегда проверяем, что он существует
- Не меняем DOM внутри циклов, если изменения можно сделать пачкой
- Показываем и скрываем элементы атрибутом `hidden` или `aria-hidden` — не инлайн-стилем `display:none`

```js
// Правильно — нашли один раз, проверили, используем
const form = document.querySelector('#login-form');
if (!form) return;

// Показать / скрыть через атрибут
element.removeAttribute('hidden');
element.setAttribute('hidden', '');

// Добавить / убрать состояние классом (когда оно чисто визуальное)
element.classList.add('is-active');
element.classList.remove('is-active');
element.classList.toggle('is-open');
```

Префикс классов состояния:

- Классы состояния, которые переключает JS, — с префиксом `is-*`: `is-active`, `is-open`, `is-loading`, `is-error`
- Классы состояния — только для визуального отображения; логическое состояние хранится в ARIA- или data-атрибутах

---

## Обработка событий

Правила:

- События вешаем через `addEventListener` — никогда через инлайн-атрибуты HTML
- Для динамических и повторяющихся элементов предпочитаем делегирование событий
- Обработчики, которые больше не нужны, всегда снимаем (модальные окна, попапы)
- Если обработчик нужно снять — именованная функция, а не анонимная

```js
// Делегирование событий — правильно для списков и повторяющихся элементов
document.addEventListener('click', (e) => {
	if (e.target.closest('[data-modal]')) {
		openModal(e.target.closest('[data-modal]').dataset.modal);
	}
});

// Именованная функция для снимаемого обработчика
function handleKeydown(e) {
	if (e.key === 'Escape') closeModal();
}

document.addEventListener('keydown', handleKeydown);
// позже:
document.removeEventListener('keydown', handleKeydown);
```

---

## Формы

Поведение форм на клиенте — только улучшение интерфейса.
Настоящая валидация — на сервере, в PHP.

За что отвечает JS в формах:

- Показывать и скрывать отклик валидации из ответа сервера
- Давать подсказки к полям на лету (не блокируя)
- Управлять состоянием загрузки во время отправки
- Отправлять форму через AJAX, если нужно

```js
// modules/form.js

function initForms() {
	const forms = document.querySelectorAll('[data-form]');
	if (!forms.length) return;

	forms.forEach((form) => {
		form.addEventListener('submit', handleSubmit);
	});
}

async function handleSubmit(e) {
	e.preventDefault();
	const form = e.currentTarget;

	setFormLoading(form, true);

	try {
		const response = await fetch(form.action, {
			method: form.method,
			body: new FormData(form),
		});

		const data = await response.json();

		if (!response.ok) {
			showFormErrors(form, data.errors);
			return;
		}

		handleFormSuccess(form, data);
	} catch (err) {
		showGlobalError(form);
	} finally {
		setFormLoading(form, false);
	}
}

function setFormLoading(form, state) {
	const btn = form.querySelector('[type="submit"]');
	if (!btn) return;
	btn.disabled = state;
	btn.setAttribute('aria-busy', String(state));
}

initForms();

function showFormErrors(form, errors = {}) {
	Object.entries(errors).forEach(([field, message]) => {
		const input = form.querySelector(`[name="${field}"]`);
		if (!input) return;
		showError(input, message);
	});
}
```

---

## Fetch / асинхронность

Правила:

- Все асинхронные запросы — через `fetch`, без XMLHttpRequest
- Всегда `async/await` — без голых цепочек `.then()`
- `fetch` всегда оборачиваем в `try/catch`
- Проверяем HTTP-статус перед обработкой успешного ответа. Если маршрут возвращает ошибки полей в JSON, читаем их в ветке ошибки.
- Пока запрос выполняется, блокируем повторное действие и показываем состояние ожидания.
- Ошибки всегда обрабатываем аккуратно — с видимым пользователю откликом

```js
async function fetchData(url, options = {}) {
	try {
		const response = await fetch(url, options);

		if (!response.ok) {
			throw new Error(`Server error: ${response.status}`);
		}

		return await response.json();
	} catch (err) {
		console.error('Fetch error:', err);
		throw err;
	}
}
```

Для новых JSON-маршрутов используем `{ success: true, data }` при успехе
и `{ success: false, errors }` при ошибках валидации. У существующих
маршрутов сохраняем формат, на который рассчитывает JS:

- `POST /orders` возвращает номер заказа в `data.number` или ошибки в `errors`.
- Изменения меню используют короткий ответ `{ success }`.
- `POST /admin/landing` возвращает `{ revision, changes }` или `{ error, fields? }`.
- Некоторые операции админки и форма брони отвечают HTML или перенаправлением.

---

## Визуальный редактор

Скрипт `landing-editor.js` редактирует размеченные фрагменты как обычный
текст. Публикация отправляет изменённые значения по ключам вместе с ревизией.
Ограничения ввода и экранирование описаны в [спецификации PHP](php.md#редактор-и-контент).

## Сообщения о результате

- Статус сохранения или отправки показываем рядом с действием через `role="status"`.
- Ошибки полей связываем с ними через `aria-describedby`. Для ошибки всей операции подходит видимый блок с `role="alert"`.
- Для подтверждения используем `<dialog>`. Диалоги `alert()`, `confirm()` и `prompt()` не используем.

---

## Обработка ошибок

Правила:

- Ошибки никогда не глушим молча — всегда логируем или показываем
- `console.error()` — для неожиданных технических ошибок
- Ошибку показываем в форме или в видимом статусе рядом с действием.
- Не показываем пользователю стек вызовов и внутренние ошибки
- Аккуратно обрабатываем сбои сети (нет интернета, сервер недоступен)

```js
// Так не делать:
try {
	await fetchData('/api/posts');
} catch (err) {
	// молча проигнорировано ← неправильно
}

// Правильно:
try {
	await fetchData('/api/posts');
} catch (err) {
	console.error('Failed to load posts:', err);
	status.textContent = 'Не удалось загрузить записи. Попробуйте ещё раз.';
}
```

---

## Доступность в JS

Правила:

- Все динамически добавленные интерактивные элементы доступны с клавиатуры
- При открытии модального окна — переносим фокус внутрь
- При закрытии модального окна — возвращаем фокус на элемент, который его открыл
- Изменения состояния отражаем через `aria-expanded`, `aria-hidden`, `aria-modal`, `aria-busy`
- Динамические обновления контента объявляются через области `aria-live`
- Не убираем обводку фокуса из JS

```js
function openModal(modal, trigger) {
	modal.removeAttribute('hidden');
	modal.setAttribute('aria-modal', 'true');
	focusTrap.activate(modal); // удерживаем фокус внутри
	modal._trigger = trigger; // запоминаем триггер, чтобы вернуть фокус
}

function closeModal(modal) {
	modal.setAttribute('hidden', '');
	modal.removeAttribute('aria-modal');
	focusTrap.deactivate();
	if (modal._trigger) modal._trigger.focus(); // возвращаем фокус
}
```

---

## Что мы не используем

- Без jQuery
- Без фронтенд-фреймворков (React, Vue, Alpine и т. п.)
- Без TypeScript
- Без сборщиков, если это не решено явно
- Без `eval()`
- Без `document.write()`
- Без инлайн-обработчиков событий в HTML
- Без `var` — только `const` и `let`
- Без глобальных переменных — всё внутри модулей
- Без `alert()`, `confirm()`, `prompt()`

---

## Правила для ИИ

ИИ обязан:

- выносить каждую новую функциональность в отдельный файл модуля в `assets/js/modules/`
- подключать скрипт с `defer` на нужной странице
- перед инициализацией проверять наличие DOM-элементов
- использовать `const` и `let` — никогда `var`
- использовать `async/await` для всех асинхронных операций
- оборачивать вызовы fetch в `try/catch`
- использовать атрибуты `data-*` как JS-хуки — не классы оформления
- синхронизировать ARIA-атрибуты состояния с изменениями состояния в JS

ИИ не должен:

- смешивать несколько фич в одном файле модуля
- использовать jQuery или любой JS-фреймворк
- использовать инлайн-обработчики событий в HTML
- использовать `var`
- использовать глобальные переменные вне модулей
- использовать `alert()`, `confirm()`, `prompt()`
- молча глушить ошибки
- использовать классы оформления как JS-селекторы для поведения
- переписывать несвязанные модули при реализации новой фичи

---

## Definition of Done

JavaScript готов, когда:

- каждая фича живёт в своём файле модуля в `assets/js/modules/`
- нужные скрипты подключены с `defer`, переменные остаются в локальной области видимости
- модули защищены от отсутствующих элементов на страницах, где они не нужны
- везде `const` / `let` — никакого `var`
- нет глобальных переменных и логики вне модулей
- асинхронные операции используют `async/await` с `try/catch`
- ARIA-атрибуты обновляются синхронно с состоянием в JS
- все интерактивные элементы остаются доступны с клавиатуры
- `alert()`, `confirm()`, `prompt()` не используются
- код читаемый, прямолинейный и поддерживается вручную
