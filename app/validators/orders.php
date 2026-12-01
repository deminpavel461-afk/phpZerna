<?php

declare(strict_types=1);

function validateDeliveryOrder(array $input): array
{
    $errors = [];
    $data = [];
    $limits = ['first_name' => 80, 'last_name' => 80, 'phone' => 32, 'email' => 254, 'address' => 300, 'comment' => 500];
    foreach ($limits as $field => $limit) {
        $raw = $input[$field] ?? '';
        $value = is_string($raw) ? trim(str_replace(["\r\n", "\r"], "\n", $raw)) : '';
        $pattern = $field === 'comment' ? '/[\x00-\x08\x0b-\x1f\x7f]/' : '/[\x00-\x1f\x7f]/';
        if (!is_string($raw) || mb_strlen($value) > $limit || preg_match($pattern, $value)) {
            $errors[$field] = "Проверьте поле. Допустимо до {$limit} символов.";
        } elseif ($field !== 'comment' && $value === '') {
            $errors[$field] = 'Заполните поле.';
        }
        $data[$field] = $value;
    }

    foreach (['first_name', 'last_name'] as $field) {
        if (!isset($errors[$field]) && !preg_match('/\p{L}/u', $data[$field])) {
            $errors[$field] = 'Укажите имя или фамилию буквами.';
        }
    }
    if (!isset($errors['phone'])) {
        $digits = preg_replace('/\D/', '', $data['phone']);
        if (!preg_match('/^\+?[0-9() .-]+$/D', $data['phone']) || strlen($digits) < 7 || strlen($digits) > 15) {
            $errors['phone'] = 'Проверьте номер телефона.';
        } else {
            $data['phone'] = (str_starts_with($data['phone'], '+') ? '+' : '') . $digits;
        }
    }
    if (!isset($errors['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Проверьте адрес электронной почты.';
    }

    $key = $input['request_key'] ?? null;
    if (!is_string($key) || !preg_match('/^[a-f0-9]{32}$/D', $key) || array_diff_key($input, $limits + ['items' => 1, 'request_key' => 1])) {
        $errors['form'] = 'Не удалось прочитать заказ. Попробуйте отправить его ещё раз.';
    }

    $items = $input['items'] ?? null;
    $data['items'] = [];
    if (!is_array($items) || !array_is_list($items) || count($items) < 1 || count($items) > 100) {
        $errors['items'] = 'В заказе должно быть от 1 до 100 строк.';
    } else {
        foreach ($items as $item) {
            if (!is_array($item) || count($item) !== 4 || !array_key_exists('volume', $item)
                || !is_int($item['id'] ?? null) || $item['id'] < 1
                || !is_int($item['quantity'] ?? null) || $item['quantity'] < 1 || $item['quantity'] > 99
                || !is_int($item['price'] ?? null) || $item['price'] < 0 || $item['price'] > 9999999
                || ($item['volume'] !== null && (!is_int($item['volume']) || $item['volume'] < 1 || $item['volume'] > 9999))) {
                $errors['items'] = 'Проверьте позиции, объёмы и количество в корзине.';
                break;
            }
            $itemKey = $item['id'] . ':' . $item['volume'];
            if (isset($data['items'][$itemKey])) {
                $errors['items'] = 'В корзине повторяется одна и та же позиция.';
                break;
            }
            $data['items'][$itemKey] = [
                'id' => $item['id'], 'volume' => $item['volume'], 'quantity' => $item['quantity'], 'price' => $item['price'],
            ];
        }
    }
    ksort($data['items'], SORT_STRING);
    $data['items'] = array_values($data['items']);
    return [$key, $data, $errors];
}

function validateOrderEvent(): array
{
    $revision = filter_var($_POST['revision'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $action = postText('action');
    $status = $action === 'status' ? postText('status') : null;
    $field = $action === 'note' ? 'order-note' : 'cancel-reason';
    $value = $_POST[$field] ?? '';
    $message = $action === 'note' || $status === 'cancelled' ? postText($field) : '';
    $errors = [];
    if (!is_string($value) || !mb_check_encoding($message, 'UTF-8') || mb_strlen($message) > 500
        || preg_match('/[\x00-\x08\x0b-\x1f\x7f]/', $message)) {
        $errors[$field] = 'Введите до 500 символов.';
    } elseif ($action === 'note' && $message === '') {
        $errors[$field] = 'Введите заметку.';
    }
    $valid = $revision !== false && ($action === 'note' || ($action === 'status' && isset(orderStatusLabels()[$status])));
    return [$valid, $revision, $status, $field, $message, $errors];
}
