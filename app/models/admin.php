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
