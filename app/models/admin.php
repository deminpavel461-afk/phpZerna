<?php

declare(strict_types=1);

function validAdminPassword(mixed $password): bool
{
    return is_string($password) && mb_check_encoding($password, 'UTF-8') && !str_contains($password, "\0")
        && mb_strlen($password, 'UTF-8') >= 12 && mb_strlen($password, 'UTF-8') <= 256;
}

function getAdminHash(PDO $database): string
{
    return (string) $database->query('SELECT password_hash FROM admin_account WHERE id = 1')->fetchColumn();
}

function setAdminHash(PDO $database, string $hash): void
{
    $database->prepare('INSERT INTO admin_account VALUES (1, ?) ON CONFLICT (id)
        DO UPDATE SET password_hash = excluded.password_hash')->execute([$hash]);
    $database->exec('DELETE FROM login_limits');
}

function changeAdminHash(PDO $database, string $previousHash, string $newHash): bool
{
    $statement = $database->prepare('UPDATE admin_account SET password_hash = ? WHERE id = 1 AND password_hash = ?');
    $statement->execute([$newHash, $previousHash]);
    return $statement->rowCount() === 1;
}

function reserveLoginAttempt(PDO $database, string $client, int $now): bool
{
    $database->prepare('DELETE FROM login_limits WHERE expires <= ?')->execute([$now]);
    $statement = $database->prepare('INSERT INTO login_limits VALUES (?, 1, ?)
        ON CONFLICT (client) DO UPDATE SET attempts = attempts + 1 WHERE attempts < 8');
    $statement->execute([$client, $now + 900]);
    return $statement->rowCount() === 1;
}

function resetLoginAttempts(PDO $database, string $client): void
{
    $database->prepare('DELETE FROM login_limits WHERE client = ?')->execute([$client]);
}

function reserveRecoveryLoginAttempt(string $client, int $now): bool
{
    $path = storagePath() . '/recovery-login.json';
    $mask = umask(0077);
    try {
        $file = is_link($path) ? false : @fopen($path, 'c+b');
    } finally {
        umask($mask);
    }
    if ($file === false) {
        return false;
    }
    try {
        if (!flock($file, LOCK_EX)) {
            return false;
        }
        $json = stream_get_contents($file, 524289);
        $limits = $json === '' ? [] : json_decode($json ?: '', true);
        if (!is_array($limits)) {
            return false;
        }
        $limits = array_filter($limits, static fn (array $entry): bool => $entry['expires'] > $now);
        $entry = $limits[$client] ?? ['attempts' => 0, 'expires' => $now + 900];
        if ($entry['attempts'] >= 8 || (!isset($limits[$client]) && count($limits) >= 4096)) {
            return false;
        }
        $entry['attempts']++;
        $limits[$client] = $entry;
        $updated = json_encode($limits, JSON_THROW_ON_ERROR);
        return rewind($file) && fwrite($file, $updated) === strlen($updated)
            && ftruncate($file, strlen($updated)) && fflush($file);
    } finally {
        fclose($file);
    }
}
