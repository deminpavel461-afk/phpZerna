<?php

declare(strict_types=1);

function validateBlogArticle(array $categories, array $articles, array $current): array
{
    $data = [
        'slug' => $current['id'] ? $current['slug'] : strtolower(postText('slug')),
        'category' => postText('category'),
        'new_category' => trim(preg_replace('/\s+/u', ' ', postText('new_category')) ?? ''),
        'topic' => trim(preg_replace('/\s+/u', ' ', postText('topic')) ?? ''),
        'title' => postText('title'),
        'summary' => postText('summary'),
        'intro' => postText('intro'),
        'heading' => postText('heading'),
        'body' => postText('body'),
        'image' => $current['image'],
        'alt' => postText('alt'),
        'related' => postText('related'),
        'position' => postText('position'),
        'published' => postText('published') === '1' ? 1 : 0,
    ];
    $errors = [];
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $data['slug']) || strlen($data['slug']) > 80) {
        $errors['slug'] = 'Используйте до 80 строчных латинских букв, цифр и дефисов.';
    } elseif (!$current['id'] && isset($articles[$data['slug']])) {
        $errors['slug'] = 'Этот адрес уже занят.';
    }
    if (mb_strlen($data['new_category']) > 80) {
        $errors['new_category'] = 'Допустимо не более 80 символов.';
    } elseif ($data['new_category'] === '' && !isset($categories[$data['category']])) {
        $errors['category'] = 'Выберите существующую рубрику или введите новую.';
    }
    if (mb_strlen($data['topic']) > 120) {
        $errors['topic'] = 'Допустимо не более 120 символов.';
    }
    foreach (['title' => [140, true], 'summary' => [300, true], 'intro' => [10000, true],
        'heading' => [140, false], 'body' => [20000, false], 'alt' => [180, false]] as $field => [$limit, $required]) {
        if ($required && $data[$field] === '') {
            $errors[$field] = 'Заполните поле.';
        } elseif (mb_strlen($data[$field]) > $limit) {
            $errors[$field] = 'Допустимо не более ' . $limit . ' символов.';
        }
    }
    if (!preg_match('/^[0-9]{1,5}$/D', $data['position'])) {
        $errors['position'] = 'Укажите целое число от 0 до 99999.';
    }
    if ($data['related'] !== '' && (!isset($articles[$data['related']]) || $data['related'] === $data['slug'])) {
        $errors['related'] = 'Выберите другую статью.';
    }
    return [$data, $errors];
}
