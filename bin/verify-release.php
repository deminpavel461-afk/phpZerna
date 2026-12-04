<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/core/release.php';

try {
    $version = verifyApplicationRelease(dirname(__DIR__), true);
    if ($version === null) {
        throw new ApplicationReleaseException('Для проверки используйте bin/verify-release.php из PHP-сборки.');
    }
    fwrite(STDOUT, "PHP-релиз проверен. Версия схемы: $version." . PHP_EOL);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
