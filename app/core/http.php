<?php

declare(strict_types=1);

function escape(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render(string $template, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require dirname(__DIR__, 2) . '/templates/' . $template . '.tpl';
}

function versionedAsset(string $path): string
{
    return $path . '?v=' . filemtime(dirname(__DIR__, 2) . $path);
}

function redirect(string $location): never
{
    header('Location: ' . $location, true, 303);
    exit;
}

function postText(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim(str_replace(["\r\n", "\r"], "\n", $value)) : '';
}

function rubles(int $price): string
{
    return number_format($price, 0, ',', ' ') . ' ₽';
}
