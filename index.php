<?php

declare(strict_types=1);

ini_set('display_errors', '0');

try {
    require __DIR__ . '/app/core/release.php';
    verifyApplicationRelease(__DIR__);
} catch (Throwable $error) {
    error_log('PHP release unavailable: ' . $error->getMessage());
    http_response_code(503);
    header('Cache-Control: no-store');
    header('Retry-After: 60');
    header('Content-Type: text/html; charset=UTF-8');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
        $page = __DIR__ . '/maintenance.html';
        if (is_readable($page)) {
            readfile($page);
        } else {
            echo 'Сайт обновляется.';
        }
    }
    exit;
}

require __DIR__ . '/app/core/database.php';
require __DIR__ . '/app/core/http.php';
require __DIR__ . '/app/models/content.php';
require __DIR__ . '/app/models/admin.php';
require __DIR__ . '/app/models/reviews.php';
require __DIR__ . '/app/models/blog.php';
require __DIR__ . '/app/models/landing-copy.php';
require __DIR__ . '/app/models/orders.php';
require __DIR__ . '/app/models/mail.php';
require __DIR__ . '/app/validators/content.php';
require __DIR__ . '/app/validators/reviews.php';
require __DIR__ . '/app/validators/blog.php';
require __DIR__ . '/app/validators/landing-copy.php';
require __DIR__ . '/app/validators/orders.php';
require __DIR__ . '/app/validators/bookings.php';
require __DIR__ . '/app/services/images.php';
require __DIR__ . '/app/services/mail.php';
require __DIR__ . '/app/controllers/admin.php';
require __DIR__ . '/app/controllers/admin-reviews.php';
require __DIR__ . '/app/controllers/admin-blog.php';
require __DIR__ . '/app/controllers/landing.php';
require __DIR__ . '/app/controllers/blog.php';
require __DIR__ . '/app/controllers/orders.php';
require __DIR__ . '/app/controllers/bookings.php';
require __DIR__ . '/app/controllers/admin-orders.php';
require __DIR__ . '/app/controllers/admin-mail.php';
require __DIR__ . '/app/controllers/privacy.php';
require __DIR__ . '/app/services/database-migrations.php';
require __DIR__ . '/app/core/database-request.php';
require __DIR__ . '/app/controllers/admin-migrations.php';
require __DIR__ . '/app/controllers/admin-backups.php';

$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    runApplicationRequest($path, $method, __DIR__ . '/app', static function (array $migrationState) use ($path, $method): void {
        if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
            header('Allow: GET, HEAD, POST');
            http_response_code(405);
        } elseif (str_starts_with($path, '/media/') && $method !== 'POST') {
            serveImage($path);
        } elseif ($path === '/admin' || str_starts_with($path, '/admin/')) {
            handleAdmin(openDatabase(), $path, $method === 'HEAD' ? 'GET' : $method, $migrationState);
        } elseif ($path === '/orders') {
            if ($method === 'POST') {
                acceptDeliveryOrder();
            } else {
                header('Allow: POST');
                http_response_code(405);
            }
        } elseif ($path === '/bookings') {
            if ($method === 'POST') {
                acceptBooking(openDatabase());
            } else {
                header('Allow: POST');
                http_response_code(405);
            }
        } elseif (in_array($path, ['/', '/index.php', '/llms.txt', '/privacy'], true) && $method === 'POST') {
            header('Allow: GET, HEAD');
            http_response_code(405);
        } elseif ($path === '/llms.txt') {
            showLlms(openDatabase());
        } elseif ($path === '/privacy') {
            showPrivacyPolicy();
        } elseif ($path === '/blog' || str_starts_with($path, '/blog/')) {
            if ($method === 'POST') {
                header('Allow: GET, HEAD');
                http_response_code(405);
            } else {
                showBlog(openDatabase(), $path);
            }
        } elseif ($path === '/' || $path === '/index.php') {
            showLanding(openDatabase());
        } elseif ($path === '/index.html') {
            redirect('/');
        } else {
            http_response_code(404);
        }
    });
} catch (DatabaseMigrationException $error) {
    error_log('Database request: ' . databaseMigrationError($error));
    showDatabaseMaintenance($method);
} catch (Throwable $error) {
    error_log(str_starts_with($path, '/admin/orders') || in_array($path, ['/admin/mail', '/bookings'], true)
        ? 'Request processing failed (' . get_class($error) . ').'
        : (string) $error);
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Страница временно недоступна.';
}
