<?php

declare(strict_types=1);

function escape(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function getPublicSiteOrigin(): string
{
    return trim(file_get_contents(dirname(__DIR__) . '/site-url.txt'));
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

function versionedStylesheetImports(string $entry): array
{
    $source = file_get_contents(dirname(__DIR__, 2) . $entry);
    if ($source === false) {
        return [versionedAsset($entry)];
    }

    $source = preg_replace('~/\*.*?\*/~s', '', $source);
    $import = <<<'REGEX'
~^\h*@import\h+url\(\h*(['"]?)\./([a-z0-9_/-]+\.css)\1\h*\)\h*;\h*\r?$~mi
REGEX;
    if (!preg_match_all($import, $source, $matches) || trim(preg_replace($import, '', $source)) !== '') {
        return [versionedAsset($entry)];
    }

    $directory = dirname($entry);

    return array_map(static fn (string $path): string => versionedAsset($directory . '/' . $path), $matches[2]);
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

function requestClientKey(): string
{
    $peer = inet_pton($_SERVER['REMOTE_ADDR'] ?? '');
    if ($peer === false) {
        throw new RuntimeException('Client address is unavailable.');
    }
    $proxies = explode(',', getenv('ZERNA_TRUSTED_PROXIES') ?: '');
    foreach ($proxies as $proxy) {
        if ($peer === inet_pton(trim($proxy))) {
            $peer = inet_pton($_SERVER['HTTP_X_REAL_IP'] ?? '');
            if ($peer === false) {
                throw new RuntimeException('Trusted proxy did not supply a valid client address.');
            }
            break;
        }
    }
    return hash('sha256', inet_ntop($peer));
}

function isSameOriginSubmission(): bool
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || getenv('ZERNA_HTTPS') === '1';
    $site = ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '');
    return (!isset($_SERVER['HTTP_SEC_FETCH_SITE']) || $_SERVER['HTTP_SEC_FETCH_SITE'] === 'same-origin')
        && (!isset($_SERVER['HTTP_ORIGIN']) || $_SERVER['HTTP_ORIGIN'] === $site);
}
