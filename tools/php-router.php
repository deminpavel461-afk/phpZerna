<?php

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (preg_match('~^/(?:assets/[a-zA-Z0-9_./-]+|manifest\.webmanifest)$~D', $path)
    && !str_contains($path, '..') && is_file(dirname(__DIR__) . $path)) {
    return false;
}
require dirname(__DIR__) . '/index.php';
