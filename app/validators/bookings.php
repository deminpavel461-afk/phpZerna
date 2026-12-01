<?php

declare(strict_types=1);

function validateBooking(int $now): array
{
    $booking = [];
    $errors = [];
    foreach (['name' => 80, 'phone' => 32, 'date' => 16, 'guests' => 2, 'comment' => 500] as $field => $limit) {
        $value = postText($field);
        $controls = $field === 'comment' ? '/[\x00-\x08\x0b-\x1f\x7f]/' : '/[\x00-\x1f\x7f]/';
        if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > $limit || preg_match($controls, $value)) {
            $errors[$field] = "Допустимо до {$limit} символов. Проверьте введённое значение.";
            $value = '';
        }
        $booking[$field] = $value;
    }
    if (!isset($errors['name']) && !preg_match('/\p{L}/u', $booking['name'])) {
        $errors['name'] = 'Укажите имя буквами.';
    }
    $digits = preg_replace('/\D/', '', $booking['phone']);
    if (!isset($errors['phone']) && (!preg_match('/^\+?[0-9() .-]+$/D', $booking['phone'])
        || strlen($digits) < 7 || strlen($digits) > 15)) {
        $errors['phone'] = 'Проверьте номер телефона.';
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $booking['date'], new DateTimeZone('Europe/Moscow'));
    if (!isset($errors['date']) && (!$date || $date->format('Y-m-d\TH:i') !== $booking['date'] || $date->getTimestamp() <= $now)) {
        $errors['date'] = 'Выберите дату и время в будущем по Санкт-Петербургу.';
    }
    if (!isset($errors['guests']) && !preg_match('/^[1-9][0-9]?$/D', $booking['guests'])) {
        $errors['guests'] = 'Укажите количество гостей от 1 до 99.';
    }
    $key = postText('request_key');
    if (!preg_match('/^[a-f0-9]{32}$/D', $key)) {
        $errors['form'] = 'Срок действия формы истёк. Попробуйте отправить заявку ещё раз.';
        $key = bin2hex(random_bytes(16));
    }
    return [$key, $booking, $errors];
}
