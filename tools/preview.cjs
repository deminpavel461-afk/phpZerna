const http = require('node:http');
const { createReadStream, realpathSync, statSync } = require('node:fs');
const path = require('node:path');

const distribution = process.argv.includes('--dist');
const root = realpathSync(path.join(__dirname, '..', distribution ? 'dist' : '.'));
const port = distribution ? 8092 : 8091;
const types = {
    '.html': 'text/html; charset=utf-8',
    '.css': 'text/css; charset=utf-8',
    '.js': 'text/javascript; charset=utf-8',
    '.svg': 'image/svg+xml',
    '.ttf': 'font/ttf',
    '.webp': 'image/webp',
    '.png': 'image/png',
    '.webmanifest': 'application/manifest+json; charset=utf-8',
    '.txt': 'text/plain; charset=utf-8',
};

const server = http.createServer((request, response) => {
    try {
        const { pathname } = new URL(request.url, 'http://127.0.0.1');
        const resource = pathname === '/' ? '/index.html' : decodeURIComponent(pathname);
        if (!['GET', 'HEAD'].includes(request.method)
            || !/^\/(?:index\.html|llms\.txt|manifest\.webmanifest|assets\/(?:[\w-]+\/)*[\w-]+\.[\w]+)$/.test(resource)) {
            response.writeHead(404).end();
            return;
        }

        const file = realpathSync(path.join(root, resource));
        const mime = types[path.extname(file)];
        if (!file.startsWith(root + path.sep) || !mime || !statSync(file).isFile()) {
            response.writeHead(404).end();
            return;
        }

        response.writeHead(200, { 'Content-Type': mime, 'Cache-Control': 'no-store' });
        if (request.method === 'HEAD') response.end();
        else createReadStream(file).on('error', () => response.destroy()).pipe(response);
    } catch {
        response.writeHead(404).end();
    }
});

server.listen(port, '127.0.0.1', () => {
    console.log(`Zerna: http://127.0.0.1:${port}/`);
});
