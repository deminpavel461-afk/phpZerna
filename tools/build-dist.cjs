const fs = require('node:fs');
const path = require('node:path');
const { createHash } = require('node:crypto');
const { execFileSync } = require('node:child_process');

const root = fs.realpathSync(path.join(__dirname, '..'));
const dist = path.join(root, 'dist');
const files = new Map();
const jsEntries = [];
const cssBundle = 'assets/css/main.css';
const jsBundle = 'assets/js/main.js';

function source(file) {
    const target = fs.realpathSync(path.join(root, file));
    if (!target.startsWith(path.join(root, 'assets') + path.sep) || !fs.statSync(target).isFile()) {
        throw new Error(`Ресурс вне assets или недоступен: ${file}`);
    }
    return fs.readFileSync(target);
}

function localReference(value, from) {
    if (!value || /^(?:#|\/\/|[a-z][a-z\d+.-]*:)/i.test(value)) return null;
    const [, pathname, suffix] = /^([^?#]+)(.*)$/.exec(value) || [];
    if (!pathname) return null;
    if (pathname.startsWith('/')) throw new Error(`Используйте относительный путь в ${from}: ${value}`);
    const file = path.posix.join(path.posix.dirname(from), decodeURIComponent(pathname));
    if (from === 'index.html' && ['llms.txt', 'manifest.webmanifest'].includes(file)) return { file, suffix };
    if (!file.startsWith('assets/') || !/^[\w./-]+$/.test(file)) throw new Error(`Недопустимый путь в ${from}: ${value}`);
    return { file, suffix };
}

function include(file) {
    if (!files.has(file)) files.set(file, source(file));
}

function bundleCss(entry, stack = []) {
    if (stack.includes(entry)) throw new Error(`Циклический CSS-импорт: ${[...stack, entry].join(' → ')}`);
    const css = source(entry).toString('utf8');
    // Каждый фрагмент перебазируется перед подстановкой в общий файл.
    const tokens = /\/\*[\s\S]*?\*\/|@import\b[^;]*(?:;|$)|url\(\s*(?:"([^"]*)"|'([^']*)'|([^\s)]+))\s*\)/gi;
    return css.replace(tokens, (match, double, single, unquoted) => {
        if (match.startsWith('/*')) return match;
        if (/^@import\b/i.test(match)) {
            const spec = /^@import\s+url\(\s*(?:"([^"]+)"|'([^']+)'|([^\s)]+))\s*\)\s*;$/i.exec(match);
            const ref = spec && localReference(spec[1] ?? spec[2] ?? spec[3], entry);
            if (!ref || ref.suffix || !ref.file.endsWith('.css')) throw new Error(`Неподдерживаемый @import в ${entry}: ${match}`);
            return bundleCss(ref.file, [...stack, entry]);
        }
        const ref = localReference(double ?? single ?? unquoted, entry);
        if (!ref) return match;
        include(ref.file);
        const rebased = path.posix.relative(path.posix.dirname(cssBundle), ref.file);
        return `url("${rebased}${ref.suffix}")`;
    });
}

function versioned(file, content) {
    files.set(file, content);
    const version = createHash('sha256').update(content).digest('hex').slice(0, 12);
    return `${file}?v=${version}`;
}

function build() {
    let html = fs.readFileSync(path.join(root, 'index.html'), 'utf8');
    const cssTag = /(<link\b[^>]*\brel="stylesheet"[^>]*\bhref=")assets\/css\/main\.css(")/gi;
    if ((html.match(cssTag) || []).length !== 1) throw new Error('Ожидалось одно подключение assets/css/main.css.');
    const css = bundleCss(cssBundle);
    html = html.replace(cssTag, (_, before, after) => before + versioned(cssBundle, css) + after);

    const scriptTag = /<script\b([^>]*)>([\s\S]*?)<\/script\s*>/gi;
    let bundleMarker;
    html = html.replace(scriptTag, (tag, attributes, body) => {
        const src = /\bsrc=(["'])(.*?)\1/i.exec(attributes)?.[2];
        if (!src || !localReference(src, 'index.html')) return tag;
        const { file, suffix } = localReference(src, 'index.html');
        if (suffix || body.trim() || !file.endsWith('.js') || !/\bdefer\b/i.test(attributes)
            || /\b(?:async|type|nomodule|integrity)\b/i.test(attributes)) {
            throw new Error(`Подключите ${src} как классический скрипт с defer.`);
        }
        jsEntries.push(source(file).toString('utf8').trimEnd());
        if (jsEntries.length !== 1) return '';
        bundleMarker = tag;
        return tag;
    });
    if (!bundleMarker) throw new Error('В index.html нет локального JS с defer.');
    const js = jsEntries.join('\n;\n') + '\n';
    // Синтаксическая проверка общего классического скрипта до записи dist.
    execFileSync(process.execPath, ['--check', '--input-type=commonjs'], { input: js, stdio: ['pipe', 'inherit', 'inherit'] });
    html = html.replace(bundleMarker, `<script src="${versioned(jsBundle, js)}" defer></script>`);

    files.set('llms.txt', fs.readFileSync(path.join(root, 'llms.txt')));
    const manifestFile = 'manifest.webmanifest';
    const manifest = fs.readFileSync(path.join(root, manifestFile));
    for (const icon of JSON.parse(manifest).icons) {
        const ref = localReference(icon.src, manifestFile);
        if (!ref) throw new Error(`Иконка приложения должна быть локальной: ${icon.src}`);
        include(ref.file);
    }
    files.set(manifestFile, manifest);

    for (const [, , value] of html.matchAll(/\bsrcset\s*=\s*(["'])(.*?)\1/gis)) {
        for (const candidate of value.split(',')) {
            const entry = /^(\S+)\s+(?:[1-9]\d*w|(?:[1-9]\d*)(?:\.\d+)?x)$/.exec(candidate.trim());
            const ref = entry && localReference(entry[1], 'index.html');
            if (!ref) throw new Error(`Недопустимый вариант srcset: ${candidate.trim()}`);
            include(ref.file);
        }
    }
    for (const match of html.matchAll(/\b(?:src|href|poster)\s*=\s*(["'])(.*?)\1/gi)) {
        const ref = localReference(match[2], 'index.html');
        if (ref && !files.has(ref.file)) include(ref.file);
    }

    if ([...files.keys()].some((file) => file.startsWith('assets/icons/'))) include('assets/icons/LICENSE.txt');
    for (const font of ['nunito', 'manrope', 'lora']) {
        if (files.has(`assets/fonts/${font}.ttf`)) include(`assets/fonts/${font}-OFL.txt`);
    }
    files.set('index.html', html);
    files.set('.htaccess', fs.readFileSync(path.join(__dirname, 'dist.htaccess')));

    // dist — одноразовый результат сборки. Ссылки и junction не удаляем.
    const existing = fs.lstatSync(dist, { throwIfNoEntry: false });
    if (existing) {
        if (!existing.isDirectory() || existing.isSymbolicLink() || fs.realpathSync(dist) !== dist) {
            throw new Error(`Небезопасный путь dist: ${dist}`);
        }
        fs.rmSync(dist, { recursive: true });
    }
    for (const [file, content] of files) {
        const target = path.join(dist, file);
        fs.mkdirSync(path.dirname(target), { recursive: true });
        fs.writeFileSync(target, content);
    }
    console.log(`Готово: ${dist} (${files.size} файлов)`);
}

try {
    build();
} catch (error) {
    console.error(error.message);
    process.exitCode = 1;
}
