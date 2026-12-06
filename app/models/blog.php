<?php

declare(strict_types=1);

function blogCategories(PDO $database): array
{
    $query = $database->prepare('SELECT slug, label FROM blog_categories ORDER BY rowid');
    $query->execute();
    return $query->fetchAll(PDO::FETCH_KEY_PAIR);
}

function getBlogArticles(PDO $database, bool $publishedOnly = false): array
{
    $query = $database->prepare(
        'SELECT * FROM blog_articles WHERE published >= :published ORDER BY position, id DESC'
    );
    $query->bindValue(':published', (int) $publishedOnly, PDO::PARAM_INT);
    $query->execute();
    $articles = array_column($query->fetchAll(), null, 'slug');
    if ($publishedOnly) {
        $articles = array_map(static function (array $article): array {
            $article['cover'] = preparePublicImage($article['image']);
            return $article;
        }, $articles);
    }
    return $articles;
}

function getBlogArticle(PDO $database, int $id): ?array
{
    $query = $database->prepare('SELECT * FROM blog_articles WHERE id = ?');
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function moveBlogArticle(PDO $database, int $id, int $revision, int $direction): bool
{
    $database->exec('BEGIN IMMEDIATE');
    try {
        $query = $database->prepare('SELECT id, position, revision FROM blog_articles ORDER BY position, id DESC');
        $query->execute();
        $rows = $query->fetchAll();
        $index = array_search($id, array_map('intval', array_column($rows, 'id')), true);
        if ($index === false || (int) $rows[$index]['revision'] !== $revision) {
            $database->exec('ROLLBACK');
            return false;
        }

        $neighbor = $index + $direction;
        if (isset($rows[$neighbor])) {
            $positions = array_map('intval', array_column($rows, 'position'));
            if (count(array_unique($positions)) !== count($positions)) {
                $positions = array_keys($rows);
            }
            [$rows[$index], $rows[$neighbor]] = [$rows[$neighbor], $rows[$index]];
            $movedIds = [$rows[$index]['id'], $rows[$neighbor]['id']];
            $update = $database->prepare('UPDATE blog_articles
                SET position = ?, revision = revision + 1 WHERE id = ?');
            foreach ($rows as $index => $row) {
                $position = $positions[$index];
                if ($position !== (int) $row['position'] || in_array($row['id'], $movedIds, true)) {
                    $update->execute([$position, $row['id']]);
                }
            }
        }
        $database->exec('COMMIT');
        return true;
    } catch (Throwable $error) {
        $database->exec('ROLLBACK');
        throw $error;
    }
}

function saveBlogArticleOrder(PDO $database, array $previous, array $order): ?array
{
    $database->exec('BEGIN IMMEDIATE');
    try {
        $query = $database->prepare('SELECT id, position FROM blog_articles ORDER BY position, id DESC');
        $query->execute();
        $rows = $query->fetchAll();
        $current = array_map('intval', array_column($rows, 'id'));
        $expectedIds = $current;
        $requestedIds = $order;
        sort($expectedIds, SORT_NUMERIC);
        sort($requestedIds, SORT_NUMERIC);
        if ($current !== $previous || $expectedIds !== $requestedIds) {
            $database->exec('ROLLBACK');
            return null;
        }

        $positions = array_map('intval', array_column($rows, 'position'));
        if (count(array_unique($positions)) !== count($positions)) {
            $positions = array_keys($rows);
        }
        $update = $database->prepare('UPDATE blog_articles
            SET position = ?, revision = revision + 1 WHERE id = ? AND position <> ?');
        foreach ($order as $index => $id) {
            $position = $positions[$index];
            $update->execute([$position, $id, $position]);
        }
        $database->exec('COMMIT');
        return $positions;
    } catch (Throwable $error) {
        $database->exec('ROLLBACK');
        throw $error;
    }
}

function saveBlogArticle(PDO $database, ?int $id, array $article, int $revision): ?int
{
    $label = $article['new_category'];
    unset($article['new_category']);
    if ($label === '') {
        return writeBlogArticle($database, $id, $article, $revision);
    }

    $database->beginTransaction();
    try {
        $key = mb_strtolower($label, 'UTF-8');
        $slug = 'rubric-' . substr(hash('sha256', $key), 0, 20);
        $insert = $database->prepare('INSERT INTO blog_categories (slug, label, name_key)
            VALUES (?, ?, ?) ON CONFLICT (name_key) DO NOTHING');
        $insert->execute([$slug, $label, $key]);
        $lookup = $database->prepare('SELECT slug FROM blog_categories WHERE name_key = ?');
        $lookup->execute([$key]);
        $article['category'] = $lookup->fetchColumn();
        $savedId = writeBlogArticle($database, $id, $article, $revision);
        if ($savedId === null) {
            $database->rollBack();
        } else {
            $database->commit();
        }
        return $savedId;
    } catch (Throwable $error) {
        $database->rollBack();
        throw $error;
    }
}

function writeBlogArticle(PDO $database, ?int $id, array $article, int $revision): ?int
{
    if ($id === null) {
        $query = $database->prepare(
            'INSERT INTO blog_articles (slug, category, topic, title, summary, intro, heading, body, image, alt, related, position, published)
             VALUES (:slug, :category, :topic, :title, :summary, :intro, :heading, :body, :image, :alt, :related, :position, :published)
             ON CONFLICT (slug) DO NOTHING'
        );
        $query->execute($article);
        return $query->rowCount() === 1 ? (int) $database->lastInsertId() : null;
    }

    unset($article['slug']);
    $query = $database->prepare(
        'UPDATE blog_articles SET category = :category, topic = :topic, title = :title, summary = :summary, intro = :intro,
         heading = :heading, body = :body, image = :image, alt = :alt, related = :related, position = :position,
         published = :published, revision = revision + 1 WHERE id = :id AND revision = :revision'
    );
    $query->execute($article + ['id' => $id, 'revision' => $revision]);
    return $query->rowCount() === 1 ? $id : null;
}
