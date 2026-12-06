<?php

declare(strict_types=1);

function reorderAdminBlog(PDO $database): void
{
    header('Content-Type: application/json; charset=UTF-8');
    $previous = filter_var_array(explode(',', postText('previous')), FILTER_VALIDATE_INT);
    $order = filter_var_array(explode(',', postText('order')), FILTER_VALIDATE_INT);
    if (count($order) < 2 || count($order) > 99999 || in_array(false, $order, true) || in_array(false, $previous, true)) {
        http_response_code(422);
        echo '{"success":false}';
        return;
    }
    $positions = saveBlogArticleOrder($database, $previous, $order);
    if ($positions === null) {
        http_response_code(409);
        echo '{"success":false}';
        return;
    }
    echo json_encode(['success' => true, 'data' => ['positions' => $positions]], JSON_THROW_ON_ERROR);
}

function handleAdminBlog(PDO $database, string $path, string $method): void
{
    $categories = blogCategories($database);
    $articles = getBlogArticles($database);
    if ($path === '/admin/blog') {
        if ($method === 'POST') {
            $direction = ['up' => -1, 'down' => 1][postText('move')] ?? null;
            $id = filter_var(postText('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $revision = filter_var(postText('revision'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($direction === null || $id === false || $revision === false) {
                http_response_code(400);
                showAdmin($database, 'error', 'Не удалось изменить порядок', ['section' => 'blog', 'message' => 'Откройте список статей и повторите действие.']);
                return;
            }
            if (!moveBlogArticle($database, $id, $revision, $direction)) {
                showAdminConflict($database, 'blog');
                return;
            }
            $_SESSION['notice'] = 'Порядок статей сохранён.';
            redirect('/admin/blog#article-' . $id);
        }
        showAdmin($database, 'blog-articles', 'Блог', compact('articles', 'categories') + ['section' => 'blog']);
        return;
    }

    $preview = str_ends_with($path, '/preview');
    if ($preview && $method !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        return;
    }
    $key = basename($preview ? dirname($path) : $path);
    $current = $key === 'new' ? [
        'id' => null, 'slug' => '', 'category' => '', 'topic' => '', 'title' => '', 'summary' => '',
        'intro' => '', 'heading' => '', 'body' => '', 'image' => '', 'alt' => '',
        'related' => '', 'position' => 100, 'published' => 0, 'revision' => 0,
    ] : getBlogArticle($database, (int) $key);
    if ($current === null) {
        http_response_code(404);
        showAdmin($database, 'error', 'Статья не найдена', ['section' => 'blog', 'message' => 'Выберите статью из списка.']);
        return;
    }

    if ($preview) {
        [$article] = validateBlogArticle($categories, $articles, $current);
        if ($article['new_category'] !== '') {
            $article['category'] = '';
            $categories[''] = $article['new_category'];
        }
        $article['cover'] = preparePublicImage($current['image']);
        $candidate = $articles[$article['related']] ?? null;
        $related = $candidate && $candidate['published'] && $candidate['slug'] !== $current['slug'] ? $candidate : null;
        render('blog', compact('article', 'categories', 'related', 'preview') + [
            'title' => $article['title'] === '' ? 'Без заголовка' : $article['title'],
            'description' => $article['summary'],
        ]);
        return;
    }

    $article = $current;
    $revision = $current['revision'];
    $errors = [];
    if ($method === 'POST') {
        [$article, $errors] = validateBlogArticle($categories, $articles, $current);
        $revision = (int) postText('revision');
        if (!$errors) {
            $upload = null;
            try {
                $upload = saveImageUpload('image', 1280);
                $article['image'] = $upload ?? $current['image'];
                $savedId = saveBlogArticle($database, $current['id'], $article, $revision);
                if ($savedId !== null) {
                    if ($upload !== null) {
                        removeUploadedImage($current['image']);
                    }
                    $_SESSION['notice'] = 'Статья сохранена.';
                    redirect('/admin/blog/' . $savedId);
                }
                removeUploadedImage($upload ?? '');
                if ($current['id'] !== null) {
                    showAdminConflict($database, 'blog');
                    return;
                }
                $errors['slug'] = 'Этот адрес уже занят.';
            } catch (InvalidArgumentException $error) {
                $errors['image'] = $error->getMessage();
            } catch (Throwable $error) {
                removeUploadedImage($upload ?? '');
                throw $error;
            }
        }
        http_response_code(422);
    }

    $cover = preparePublicImage($current['image']);
    $previewCards = array_slice(array_filter(
        $articles,
        static fn (array $item): bool => $item['published'] && $item['id'] !== $current['id'],
    ), 0, 3, true);
    foreach ($previewCards as &$item) {
        $item['cover'] = preparePublicImage($item['image']);
    }
    unset($item);
    $topics = array_unique(array_filter(array_column($articles, 'topic'), static fn (string $value): bool => $value !== ''));
    showAdmin($database, 'blog-article', $current['id'] === null ? 'Новая статья' : 'Редактирование статьи',
        compact('article', 'articles', 'categories', 'current', 'revision', 'errors', 'cover', 'previewCards', 'topics') + ['section' => 'blog']);
}
