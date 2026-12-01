<?php

declare(strict_types=1);

function acceptBooking(PDO $database): void
{
    if (!isSameOriginSubmission()) {
        http_response_code(403);
        showLanding($database, bookingForm: ['errors' => ['form' => 'Откройте форму брони на сайте кофейни.']]);
        return;
    }
    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 8192) {
        http_response_code(413);
        showLanding($database, bookingForm: ['errors' => ['form' => 'Сократите комментарий и повторите отправку.']]);
        return;
    }

    $now = time();
    [$key, $booking, $errors] = validateBooking($now);
    $status = 422;
    if (!$errors) {
        $client = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'local');
        $status = reserveBookingAttempt($database, $client, $now) ? queueBookingMail($database, $booking, $key, $now) : 429;
        if ($status < 300) {
            redirect('/?booking=received#order');
        }
        $errors['form'] = match ($status) {
            409 => 'Эта заявка уже отправлена. Проверьте данные и попробуйте ещё раз.',
            429 => 'Вы отправили несколько заявок. Повторите попытку через несколько минут.',
            default => 'Форма брони временно недоступна.',
        };
        if ($status === 409) {
            $key = bin2hex(random_bytes(16));
        }
    }
    http_response_code($status);
    showLanding($database, bookingForm: ['key' => $key, 'values' => $booking, 'errors' => $errors]);
}
