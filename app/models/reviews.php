<?php

declare(strict_types=1);

function getReviews(PDO $database, bool $publishedOnly = false): array
{
    $query = $database->prepare(
        'SELECT id, author, rating, body, source, image, published FROM reviews
         WHERE published >= :published ORDER BY id DESC'
    );
    $query->bindValue(':published', (int) $publishedOnly, PDO::PARAM_INT);
    $query->execute();
    return $query->fetchAll();
}

function getReview(PDO $database, int $id): ?array
{
    $query = $database->prepare('SELECT * FROM reviews WHERE id = ?');
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function saveReview(PDO $database, ?int $id, array $review, int $revision): ?int
{
    if ($id === null) {
        $query = $database->prepare(
            'INSERT INTO reviews (author, rating, body, source, image, published)
             VALUES (:author, :rating, :body, :source, :image, :published)'
        );
        $query->execute($review);
        return (int) $database->lastInsertId();
    }

    $query = $database->prepare(
        'UPDATE reviews SET author = :author, rating = :rating, body = :body, source = :source,
         image = :image, published = :published, revision = revision + 1
         WHERE id = :id AND revision = :revision'
    );
    $query->execute($review + ['id' => $id, 'revision' => $revision]);
    return $query->rowCount() === 1 ? $id : null;
}
