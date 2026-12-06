
const fs = require('node:fs');
const path = require('node:path');
const { createHash } = require('node:crypto');
const { spawnSync } = require('node:child_process');

const root = fs.realpathSync(path.join(__dirname, '..'));
const output = path.join(root, 'dist-php');
const files = new Map();
const names = new Set();
const sha256 = content => createHash('sha256').update(content).digest('hex');

function checkSource(relativePath, directory = false) {
    const absolutePath = path.join(root, relativePath);
    const entry = fs.lstatSync(absolutePath);
    if (entry.isSymbolicLink() || fs.realpathSync(absolutePath) !== absolutePath
        || (directory ? !entry.isDirectory() : !entry.isFile())) {
        throw new Error('Недопустимый путь в исходниках PHP-релиза: ' + relativePath);
    }
    return absolutePath;
}

function include(relativePath) {
    const absolutePath = checkSource(relativePath);
    const portableName = relativePath.toLowerCase();
    if (names.has(portableName)) {
        throw new Error('Повторяется путь в сборке: ' + relativePath);
    }
    names.add(portableName);
    files.set(relativePath, fs.readFileSync(absolutePath));
}

function collect(directory, allowed, strict = false) {
    for (const entry of fs.readdirSync(checkSource(directory, true), { withFileTypes: true })) {
        const relativePath = directory + '/' + entry.name;
        const ordinaryName = /^[a-z0-9][a-z0-9_.-]*$/i.test(entry.name);
        if (ordinaryName && !strict && entry.isDirectory()) {
            collect(relativePath, allowed);
        } else if (ordinaryName && allowed.test(entry.name)) {
            include(relativePath);
        } else if (strict) {
            throw new Error('Недопустимый файл в каталоге миграций: ' + relativePath);
        }
    }
}

function collectRelease() {
    for (const file of [
        '.htaccess', 'index.php', 'maintenance.html', 'manifest.webmanifest',
        'app/landing-copy.php', 'app/schema.sql', 'app/seed.sql', 'app/site-url.txt',
        'bin/setup.php', 'bin/verify-release.php', 'bin/purge-orders.php', 'bin/send-mail.php',
    ]) {
        include(file);
    }
    for (const folder of ['controllers', 'core', 'models', 'services', 'validators']) {
        collect('app/' + folder, /\.php$/);
    }
    collect('app/migrations', /^[0-9]{3}-[a-z0-9]+(?:-[a-z0-9]+)*\.php$/, true);
    collect('templates', /\.tpl$/);
    collect('assets/css', /\.css$/);
    collect('assets/js', /\.js$/);
    collect('assets/fonts', /(?:\.(?:ttf|woff2?)|-OFL\.txt)$/);
    collect('assets/icons', /(?:\.(?:svg|png|webp)|(?:^|-)LICENSE\.txt)$/);
    collect('assets/images', /\.(?:webp|avif|png|jpe?g|svg)$/);

    const migrations = [...files.keys()].filter(name => name.startsWith('app/migrations/'))
        .map(name => Number(name.slice('app/migrations/'.length, 'app/migrations/'.length + 3)))
        .sort((a, b) => a - b);
    if (migrations.length === 0 || migrations.some((version, index) => version !== index + 1)) {
        throw new Error('Номера миграций должны начинаться с 001 и идти без пропусков и повторов.');
    }

    const bootstrap = 'app/core/release.php';
    const source = files.get(bootstrap).toString('utf8');
    const developmentFlag = 'const ZERNA_PACKAGED_RELEASE = false;';
    if (source.split(developmentFlag).length !== 2) {
        throw new Error('Не найден флаг собранного PHP-релиза.');
    }
    files.set(bootstrap, Buffer.from(source.replace(developmentFlag, 'const ZERNA_PACKAGED_RELEASE = true;')));

    const siteOrigin = files.get('app/site-url.txt').toString('utf8').trim();
    const siteUrl = new URL(siteOrigin);
    if (siteUrl.protocol !== 'https:' || siteUrl.origin !== siteOrigin || !siteUrl.hostname.includes('.')) {
        throw new Error('Укажите основной HTTPS-адрес сайта без пути в app/site-url.txt.');
    }
    files.set('robots.txt', Buffer.from('User-agent: *\nDisallow: /admin\nDisallow: /storage/\n\nSitemap: '
        + siteOrigin + '/sitemap.xml\n'));
    files.set('sitemap.xml', Buffer.from('<?xml version="1.0" encoding="UTF-8"?>\n'
        + '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n'
        + '    <url><loc>' + siteOrigin + '/</loc></url>\n</urlset>\n'));

    return migrations.at(-1);
}

function checkRelease(directory) {
    const checker = path.join(__dirname, 'check-php-schema.php');
    const php = process.env.ZERNA_PHP_BIN || 'php';
    let result = spawnSync(php, [checker, directory], { cwd: root, encoding: 'utf8', timeout: 120000 });
    if (!process.env.ZERNA_PHP_BIN && result.error?.code === 'ENOENT') {
        const portablePath = path.relative(root, directory).split(path.sep).join('/');
        result = spawnSync('docker', [
            'compose', 'exec', '-T', 'webserver', 'php', '/var/www/html/tools/check-php-schema.php',
            '/var/www/html/' + portablePath,
        ], { cwd: path.dirname(root), encoding: 'utf8', timeout: 120000 });
    }
    if (result.error || result.status !== 0) {
        const reason = [result.stdout, result.stderr, result.error?.message].filter(Boolean).join('\n').trim();
        throw new Error('Проверка PHP-релиза не пройдена. Используйте PHP CLI с PDO SQLite и mbstring или запущенный сервис webserver в Docker.'
            + (reason ? '\n' + reason : ''));
    }
    console.log(result.stdout.trim());
}

function assertOutputDirectory(directory) {
    const entry = fs.lstatSync(directory, { throwIfNoEntry: false });
    if (entry && (!entry.isDirectory() || entry.isSymbolicLink() || fs.realpathSync(directory) !== directory)) {
        throw new Error('Небезопасный путь сборки: ' + directory);
    }
    return entry !== undefined;
}

function build() {
    assertOutputDirectory(output);
    const version = collectRelease();
    const temporary = fs.mkdtempSync(path.join(root, '.dist-php-stage-'));
    const staged = path.join(temporary, 'package');
    const previous = path.join(temporary, 'previous');
    let preserveTemporary = false;

    try {
        const manifestFiles = {};
        for (const file of [...files.keys()].sort()) {
            const content = files.get(file);
            const destination = path.join(staged, file);
            fs.mkdirSync(path.dirname(destination), { recursive: true });
            fs.writeFileSync(destination, content);
            manifestFiles[file] = sha256(content);
        }
        const manifest = { format: 1, schema_version: version, files: manifestFiles };
        fs.writeFileSync(path.join(staged, 'app/release.json'), JSON.stringify(manifest, null, 2) + '\n');
        checkRelease(staged);

        assertOutputDirectory(staged);
        const hadPrevious = assertOutputDirectory(output);
        if (hadPrevious) {
            fs.renameSync(output, previous);
        }
        try {
            fs.renameSync(staged, output);
        } catch (error) {
            if (hadPrevious) {
                try {
                    fs.renameSync(previous, output);
                } catch {
                    preserveTemporary = true;
                    throw new Error('Не удалось заменить dist-php. Предыдущая сборка сохранена в ' + previous, { cause: error });
                }
            }
            throw error;
        }
        console.log('Готово: ' + output + ' (' + (files.size + 1) + ' файлов, схема ' + version + ')');
    } finally {
        if (!preserveTemporary && path.dirname(temporary) === root && fs.realpathSync(temporary) === temporary) {
            fs.rmSync(temporary, { recursive: true });
        }
    }
}

try {
    build();
} catch (error) {
    console.error(error.message);
    process.exitCode = 1;
}
