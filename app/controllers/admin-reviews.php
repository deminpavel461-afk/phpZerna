<?php

declare(strict_types=1);

function editAdminReview(PDO $database, ?int $id, string $method): void
{
    $current = $id === null ? [
        'author' => '', 'rating' => '', 'body' => '', 'source' => '', 'image' => '', 'published' => 1, 'revision' => 0,
    ] : getReview($database, $id);
    if ($current === null) {
        http_response_code(404);
        showAdmin($database, 'error', 'Отзыв не найден', [
            'section' => 'reviews', 'message' => 'Выберите отзыв из списка.',
        ]);
        return;
    }

    $review = $current;
    $errors = [];
    $revision = $current['revision'];
    if ($method === 'POST') {
        [$review, $errors] = validateReview();
        $revision = (int) postText('revision');
        $review['image'] = $current['image'];
        if (!$errors) {
            $upload = null;
            try {
                $upload = saveImageUpload('image', 320);
                $review['image'] = $upload ?? $current['image'];
                $savedId = saveReview($database, $id, $review, $revision);
            } catch (InvalidArgumentException $error) {
                $errors['image'] = $error->getMessage();
            } catch (Throwable $error) {
                removeUploadedImage($upload ?? '');
                throw $error;
            }
            if (!$errors) {
                if ($savedId === null) {
                    removeUploadedImage($upload ?? '');
                    showAdminConflict($database, 'reviews');
                    return;
                }
                if ($upload !== null) {
                    removeUploadedImage($current['image']);
                }
                $_SESSION['notice'] = 'Отзыв сохранён.';
                redirect('/admin/reviews/' . $savedId);
            }
        }
        http_response_code(422);
    }

    showAdmin($database, 'review', $id === null ? 'Новый отзыв' : 'Редактирование отзыва', [
        'section' => 'reviews', 'review' => $review, 'revision' => $revision, 'errors' => $errors,
        'portrait' => preparePublicImage($current['image']),
    ]);
}
