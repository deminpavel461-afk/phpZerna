<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

try {
    require dirname(__DIR__) . '/app/core/release.php';
    verifyApplicationRelease(dirname(__DIR__));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}

require dirname(__DIR__) . '/app/core/database.php';
require dirname(__DIR__) . '/app/models/admin.php';
require dirname(__DIR__) . '/app/services/database-migrations.php';

function readCustomAdminPassword(): string
{
    $terminalSettings = '';
    if (stream_isatty(STDIN)) {
        if (PHP_OS_FAMILY === 'Windows') {
            throw new RuntimeException('Для скрытого ввода на Windows запустите эту команду внутри Docker.');
        }
        $terminalSettings = trim((string) shell_exec('stty -g'));
        if (!preg_match('/^[a-f0-9:]+$/iD', $terminalSettings)) {
            throw new RuntimeException('Не удалось включить скрытый ввод пароля.');
        }
        exec('stty -echo', result_code: $status);
        if ($status !== 0) {
            throw new RuntimeException('Не удалось включить скрытый ввод пароля.');
        }
    }

    try {
        fwrite(STDERR, 'Новый пароль: ');
        $entered = fgets(STDIN);
        fwrite(STDERR, "\nПовторите пароль: ");
        $confirmed = fgets(STDIN);
    } finally {
        if ($terminalSettings !== '') {
            exec('stty ' . escapeshellarg($terminalSettings));
        }
        fwrite(STDERR, PHP_EOL);
    }

    if ($entered === false || $confirmed === false) {
        throw new InvalidArgumentException('Введите пароль и повторите его.');
    }
    $password = rtrim($entered, "\r\n");
    if (!validAdminPassword($password)) {
        throw new InvalidArgumentException('Введите пароль длиной от 12 до 256 символов.');
    }
    if ($password !== rtrim($confirmed, "\r\n")) {
        throw new InvalidArgumentException('Пароли не совпадают.');
    }
    return $password;
}

try {
    umask(0077);
    prepareDatabaseStorage();
    if (in_array('--prepare-storage', $argv, true)) {
        echo "Storage ready.\n";
        exit;
    }
    runDatabaseMigration(dirname(__DIR__) . '/app', in_array('--retry-migration', $argv, true));
    withDatabaseMigrationLock(static function () use ($argv): void {
        $database = openCompatibleDatabase();
        if ($database === null) {
            throw new RuntimeException('Database version changed after initialization.');
        }
        $databaseOnly = in_array('--database-only', $argv, true);
        if (!$databaseOnly && in_array('--set-password', $argv, true)) {
            setAdminHash($database, password_hash(readCustomAdminPassword(), PASSWORD_ARGON2ID));
            echo "Пароль администратора сохранён.\n";
        } elseif (!$databaseOnly && (getAdminHash($database) === '' || in_array('--rotate-password', $argv, true))) {
            $password = bin2hex(random_bytes(16));
            setAdminHash($database, password_hash($password, PASSWORD_DEFAULT));
            echo "Admin password (store it now): ", $password, PHP_EOL;
        }
        echo $databaseOnly ? "Storage ready.\n" : "Storage ready. Open /admin on your server.\n";
    }, LOCK_SH);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
