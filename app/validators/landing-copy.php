<?php

declare(strict_types=1);

function validateLandingCopyChanges(string $json, array $fields): array
{
    try {
        $input = json_decode($json, false, 4, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        return [[], [], false];
    }
    if (!$input instanceof stdClass || !get_object_vars($input)) {
        return [[], [], false];
    }
    $changes = [];
    $errors = [];
    foreach ($input as $key => $text) {
        if (!isset($fields[$key])) {
            return [[], [], false];
        }
        $limit = $fields[$key]['limit'];
        if (!is_string($text) || preg_match('/[\x00-\x1F\x7F\x{2028}\x{2029}]/u', $text)) {
            $errors[$key] = 'Введите текст в одну строку.';
            continue;
        }
        $text = preg_replace('/^\s+|\s+$/u', '', $text);
        if ($text === '' || mb_strlen($text, 'UTF-8') > $limit) {
            $errors[$key] = "Введите от 1 до $limit символов.";
            continue;
        }
        $changes[$key] = $text;
    }
    return [$changes, $errors, true];
}
