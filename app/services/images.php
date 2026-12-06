<?php

declare(strict_types=1);

const ITEM_IMAGE_MAX_WIDTH = 1004;

function preparePublicImage(string $source): array
{
    if ($source === '') {
        return [];
    }
    if (str_starts_with($source, 'media/')) {
        $root = storagePath() . '/';
        $small = substr($source, 0, -5) . '-small.webp';
    } else {
        $root = dirname(__DIR__, 2) . '/';
        $small = str_starts_with($source, 'assets/images/blog-') && str_ends_with($source, '-960w.webp')
            ? substr($source, 0, -9) . '480w.webp'
            : substr($source, 0, -5) . (str_contains($source, 'neighborhood') ? '-739w.webp' : '-380w.webp');
    }
    $fullSize = is_file($root . $source) ? getimagesize($root . $source) : false;
    if (!$fullSize) {
        return [];
    }
    $image = ['src' => '/' . $source, 'width' => $fullSize[0], 'height' => $fullSize[1], 'srcset' => ''];
    $smallSize = is_file($root . $small) ? getimagesize($root . $small) : false;
    if ($smallSize && $smallSize[0] < $fullSize[0]) {
        $image['src'] = '/' . $small;
        $image['srcset'] = '/' . $small . ' ' . $smallSize[0] . 'w, /' . $source . ' ' . $fullSize[0] . 'w';
    }
    return $image;
}

function saveImageUpload(string $field, int $width): ?string
{
    $file = $_FILES[$field] ?? null;
    if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    return encodeImageUpload($file, $width, 'media');
}

function encodeImageUpload(array $file, int $width, string $target): string
{
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 8 * 1024 * 1024) {
        throw new InvalidArgumentException('Загрузите изображение размером до 8 МБ.');
    }
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $size = @getimagesize($file['tmp_name']);
    $types = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG, 'webp' => IMAGETYPE_WEBP];
    if (!$size || $size[2] !== ($types[$extension] ?? null) || $size[0] * $size[1] > 16000000) {
        throw new InvalidArgumentException('Выберите JPEG, PNG или WebP до 16 мегапикселей.');
    }
    $source = @imagecreatefromstring(file_get_contents($file['tmp_name']));
    if (!$source) {
        throw new InvalidArgumentException('Не удалось прочитать изображение. Выберите другой файл.');
    }
    $width = min($width, $size[0]);
    $key = bin2hex(random_bytes(16));
    $directory = storagePath() . '/' . $target . '/';
    foreach (['' => $width, '-small' => max(1, intdiv($width, 2))] as $suffix => $targetWidth) {
        $height = max(1, (int) round($size[1] * $targetWidth / $size[0]));
        $image = imagescale($source, $targetWidth, $height);
        if (!$image || !imagesavealpha($image, true) || !imagewebp($image, $directory . $key . $suffix . '.webp', 85)) {
            removeUploadedImage($target . '/' . $key . '.webp');
            throw new RuntimeException('Could not encode uploaded image.');
        }
    }
    return $target . '/' . $key . '.webp';
}

function removeUploadedImage(string $image): void
{
    if (!preg_match('~^(media|batch-media)/([a-f0-9]{32})\.webp$~D', $image, $matches)) {
        return;
    }
    foreach (['', '-small'] as $suffix) {
        $file = storagePath() . '/' . $matches[1] . '/' . $matches[2] . $suffix . '.webp';
        if (is_file($file) && !@unlink($file)) {
            error_log('Could not remove superseded image.');
        }
    }
}

function stageMenuBatchImages(array $uploads): array
{
    if ($uploads && !is_array($uploads['error'] ?? null)) {
        throw new InvalidArgumentException('Выберите фотографии через поле загрузки.');
    }
    $files = [];
    $bytes = 0;
    foreach ($uploads['error'] ?? [] as $index => $error) {
        if ($error === UPLOAD_ERR_NO_FILE) continue;
        $name = basename(str_replace('\\', '/', $uploads['name'][$index]));
        $key = mb_strtolower(trim($name));
        if (!mb_check_encoding($name, 'UTF-8') || $key === '' || isset($files[$key])) {
            throw new InvalidArgumentException('У каждого файла должно быть уникальное имя.');
        }
        $size = $uploads['size'][$index];
        $bytes += $size;
        $files[$key] = ['name' => $name, 'size' => $size, 'error' => $error, 'tmp_name' => $uploads['tmp_name'][$index]];
    }
    if (count($files) > 20 || $bytes > 8 * 1024 * 1024) {
        throw new InvalidArgumentException('Загрузите до 20 фотографий общим размером до 8 МБ.');
    }
    if (!$files) return [];
    $directory = storagePath() . '/batch-media';
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Could not create batch image directory.');
    }
    foreach (glob($directory . '/*.webp') as $file) {
        if (filemtime($file) < time() - 86400) {
            @unlink($file);
        }
    }
    $staged = [];
    try {
        foreach ($files as $key => $file) {
            try {
                $staged[$key] = ['name' => $file['name'], 'path' => encodeImageUpload($file, ITEM_IMAGE_MAX_WIDTH, 'batch-media')];
            } catch (InvalidArgumentException $error) {
                throw new InvalidArgumentException($file['name'] . '. ' . $error->getMessage());
            }
        }
        return $staged;
    } catch (Throwable $error) {
        foreach ($staged as $file) removeUploadedImage($file['path']);
        throw $error;
    }
}

function copyMenuBatchImage(string $source): string
{
    $key = bin2hex(random_bytes(16));
    $target = 'media/' . $key . '.webp';
    foreach (['', '-small'] as $suffix) {
        if (!@copy(storagePath() . '/' . substr($source, 0, -5) . $suffix . '.webp',
            storagePath() . '/media/' . $key . $suffix . '.webp')) {
            removeUploadedImage($target);
            throw new RuntimeException('Could not copy batch image.');
        }
    }
    return $target;
}

function serveImage(string $path): void
{
    if (preg_match('~^/media/([a-f0-9]{32}(?:-small)?\.webp)$~D', $path, $matches)) {
        $file = storagePath() . '/media/' . $matches[1];
        if (is_file($file)) {
            header('Content-Type: image/webp');
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: public, max-age=31536000, immutable');
            readfile($file);
            return;
        }
    }
    http_response_code(404);
}
