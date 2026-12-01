<?php

declare(strict_types=1);

function getLandingCopy(PDO $database): array
{
    // The public page can render its defaults while an existing deployment awaits setup.
    if ((int) $database->query('PRAGMA user_version')->fetchColumn() < 5) {
        return ['revision' => null, 'overrides' => []];
    }
    $row = $database->query('SELECT revision, overrides FROM landing_copy WHERE id = 1')->fetch();
    return [
        'revision' => (int) $row['revision'],
        'overrides' => json_decode($row['overrides'], true, flags: JSON_THROW_ON_ERROR),
    ];
}

function publishLandingCopy(PDO $database, int $revision, array $overrides): bool
{
    $statement = $database->prepare('UPDATE landing_copy SET overrides = ?, revision = revision + 1 WHERE id = 1 AND revision = ?');
    $statement->execute([json_encode((object) $overrides, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $revision]);
    return $statement->rowCount() === 1;
}
