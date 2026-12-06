<?php

declare(strict_types=1);

function validateReview(): array
{
    $review = [
        'author' => postText('author'),
        'rating' => postText('rating'),
        'body' => postText('body'),
        'source' => postText('source'),
        'published' => postText('published') === '1' ? 1 : 0,
    ];
    $errors = [];
    if ($review['author'] === '' || mb_strlen($review['author']) > 80 || str_contains($review['author'], "\n")) {
        $errors['author'] = 'Введите имя гостя длиной до 80 символов.';
    }
    if (!preg_match('/^[1-5]$/D', $review['rating'])) {
        $errors['rating'] = 'Выберите оценку от 1 до 5.';
    }
    if ($review['body'] === '' || mb_strlen($review['body']) > 600) {
        $errors['body'] = 'Введите текст отзыва длиной до 600 символов.';
    }
    if (mb_strlen($review['source']) > 80 || str_contains($review['source'], "\n")) {
        $errors['source'] = 'Введите название источника длиной до 80 символов.';
    }
    return [$review, $errors];
}
