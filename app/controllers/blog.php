<?php

declare(strict_types=1);

function showBlog(PDO $database, string $path): void
{
    $all = getBlogArticles($database, true);
    $categories = blogCategories($database);
    $category = $_GET['category'] ?? null;
    $category = is_string($category) && isset($categories[$category]) ? $category : null;
    $slug = $path === '/blog' ? null : substr($path, strlen('/blog/'));
    $article = $slug === null ? null : ($all[$slug] ?? null);
    if ($slug !== null && $article === null) {
        http_response_code(404);
        return;
    }

    $articles = $category === null ? $all : array_filter(
        $all,
        static fn (array $item): bool => $item['category'] === $category,
    );
    $related = $article ? ($all[$article['related']] ?? null) : null;
    $title = $article['title'] ?? 'Все статьи';
    $description = $article['summary'] ?? 'Журнал Зёрен о напитках, выпечке и кофе дома.';
    render('blog', compact('articles', 'categories', 'category', 'article', 'related', 'title', 'description', 'path'));
}
