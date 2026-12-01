<?php

declare(strict_types=1);

const BOOKING_MAIL_RETENTION_DAYS = 30;
// Some PHP cURL builds do not expose libcurl's CURLE_LOGIN_DENIED constant.
const SMTP_CURL_LOGIN_DENIED = 67;

function mailProviders(): array
{
    $providers = ['off' => 'Выключено', 'yandex' => 'Яндекс Почта', 'gmail' => 'Gmail'];
    if (getenv('ZERNA_MAILPIT') === '1') {
        $providers['mailpit'] = 'Mailpit (локальная проверка)';
    }
    return $providers;
}

function mailEnabled(array $settings): bool
{
    return $settings['provider'] !== 'off' && isset(mailProviders()[$settings['provider']]);
}

function validMailAddress(string $address): bool
{
    return strlen($address) <= 254 && !strpbrk($address, "<>\r\n") && filter_var($address, FILTER_VALIDATE_EMAIL) !== false;
}

function mailEncryptionKey(bool $create): string
{
    $mask = umask(0077);
    try {
        $file = fopen(storagePath() . '/smtp.key', $create ? 'c+b' : 'rb');
    } finally {
        umask($mask);
    }
    if ($file === false) {
        throw new RuntimeException('SMTP encryption key is unavailable.');
    }
    try {
        if (!flock($file, $create ? LOCK_EX : LOCK_SH)) {
            throw new RuntimeException('SMTP encryption key could not be locked.');
        }
        $key = stream_get_contents($file, 33);
        if ($key === '' && $create) {
            $key = random_bytes(32);
            if (fwrite($file, $key) !== 32 || !fflush($file)) {
                throw new RuntimeException('SMTP encryption key could not be saved.');
            }
        }
        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('SMTP encryption key is invalid.');
        }
        return $key;
    } finally {
        fclose($file);
    }
}

function encryptMailPassword(string $password, array $settings): string
{
    $iv = random_bytes(12);
    $context = $settings['provider'] . ':' . $settings['sender'];
    $ciphertext = openssl_encrypt($password, 'aes-256-gcm', mailEncryptionKey(true), OPENSSL_RAW_DATA, $iv, $tag, $context);
    if ($ciphertext === false) {
        throw new RuntimeException('SMTP password could not be encrypted.');
    }
    return base64_encode($iv . $tag . $ciphertext);
}

function decryptMailPassword(array $settings): string
{
    $data = base64_decode($settings['secret'], true);
    if ($data === false || strlen($data) <= 28 || !is_file(storagePath() . '/smtp.key')) {
        throw new RuntimeException('SMTP password is unavailable.');
    }
    $context = $settings['provider'] . ':' . $settings['sender'];
    $password = openssl_decrypt(substr($data, 28), 'aes-256-gcm', mailEncryptionKey(false), OPENSSL_RAW_DATA,
        substr($data, 0, 12), substr($data, 12, 16), $context);
    if ($password === false) {
        throw new RuntimeException('SMTP password could not be decrypted.');
    }
    return $password;
}

function smtpMessageId(array $settings, string $identifier): string
{
    return '<' . $identifier . '@' . substr(strrchr($settings['sender'], '@'), 1) . '>';
}

function encodeMailPart(string $type, string $content): string
{
    $content = str_replace(["\r\n", "\r"], "\n", $content);
    return "Content-Type: {$type}; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode(str_replace("\n", "\r\n", $content)));
}

/** @return array{0: string, 1: bool} Error message and whether to retry automatically. */
function sendSmtpMail(array $settings, string $recipient, string $subject, string $body, string $messageId, ?string $html = null): array
{
    $url = match ($settings['provider']) {
        'yandex' => 'smtps://smtp.yandex.ru:465',
        'gmail' => 'smtp://smtp.gmail.com:587',
        'mailpit' => getenv('ZERNA_MAILPIT') === '1' ? 'smtp://mailpit:1025' : '',
        default => '',
    };
    if ($url === '' || !validMailAddress($settings['sender']) || !validMailAddress($recipient)) {
        return ['Проверьте провайдера и адреса отправителя и получателя.', false];
    }
    if (!function_exists('curl_init')) {
        return ['На сервере отсутствует расширение PHP cURL.', false];
    }

    $options = [
        CURLOPT_MAIL_FROM => '<' . $settings['sender'] . '>',
        CURLOPT_MAIL_RCPT => ['<' . $recipient . '>'],
        CURLOPT_UPLOAD => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_PROXY => '',
    ];
    if ($settings['provider'] !== 'mailpit') {
        try {
            $password = decryptMailPassword($settings);
        } catch (RuntimeException) {
            return ['Сохраните пароль приложения заново.', false];
        }
        $options += [
            CURLOPT_USERNAME => $settings['sender'],
            CURLOPT_PASSWORD => $password,
            CURLOPT_USE_SSL => CURLUSESSL_ALL,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];
    }

    $headers = [
        'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000',
        'Message-ID: ' . smtpMessageId($settings, $messageId),
        'From: =?UTF-8?B?' . base64_encode('Кофейня «Зерна»') . '?= <' . $settings['sender'] . '>',
        'To: <' . $recipient . '>',
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'MIME-Version: 1.0',
    ];
    $content = encodeMailPart('text/plain', $body);
    if ($html !== null) {
        $boundary = 'zerna-' . bin2hex(random_bytes(16));
        $content = 'Content-Type: multipart/alternative; boundary="' . $boundary . "\"\r\n\r\n"
            . "--{$boundary}\r\n" . $content
            . "--{$boundary}\r\n" . encodeMailPart('text/html', $html)
            . "--{$boundary}--\r\n";
    }
    $message = implode("\r\n", $headers) . "\r\n" . $content;
    $stream = fopen('php://memory', 'w+b');
    fwrite($stream, $message);
    rewind($stream);
    try {
        $connection = curl_init($url);
        if ($connection === false
            || !curl_setopt_array($connection, $options + [CURLOPT_INFILE => $stream, CURLOPT_INFILESIZE => strlen($message)])) {
            return ['Не удалось настроить SMTP-подключение на сервере сайта.', false];
        }
        if (curl_exec($connection) !== false) {
            return ['', false];
        }
        $code = curl_errno($connection);
        $status = curl_getinfo($connection, CURLINFO_RESPONSE_CODE);
        $endpoint = parse_url($url, PHP_URL_HOST) . ':' . parse_url($url, PHP_URL_PORT);
        $error = match (true) {
            $code === SMTP_CURL_LOGIN_DENIED || $status === 535 => 'SMTP отклонил вход. Проверьте ящик и пароль приложения.',
            $code === CURLE_COULDNT_RESOLVE_HOST || $code === CURLE_COULDNT_CONNECT
                || $code === CURLE_OPERATION_TIMEDOUT => "Сервер сайта не смог подключиться к {$endpoint}. Проверьте исходящий доступ к этому порту.",
            $status >= 400 => 'SMTP-сервер отклонил письмо. Код ' . $status . '.',
            default => 'Не удалось отправить письмо. Код cURL ' . $code . '.',
        };
        $retryable = $status < 500 && $code !== SMTP_CURL_LOGIN_DENIED;
        return [$error, $retryable];
    } finally {
        fclose($stream);
    }
}

function queuedMailMessage(PDO $database, array $settings, array $job): array
{
    if ($job['kind'] === 'booking') {
        $booking = json_decode($job['payload'], true, 8, JSON_THROW_ON_ERROR);
        $date = str_replace('T', ' в ', $booking['date']);
        $lines = ["Имя: {$booking['name']}", "Телефон: {$booking['phone']}",
            "Дата и время в Санкт-Петербурге: {$date}", "Гостей: {$booking['guests']}"];
        if ($booking['comment'] !== '') {
            $lines[] = "Комментарий: {$booking['comment']}";
        }
        $lines[] = "\nПозвоните гостю, чтобы согласовать бронь.";
        return ['recipient' => $settings['recipient'], 'subject' => 'Заявка на бронь', 'body' => implode("\n", $lines)];
    }
    $number = (int) $job['order_id'];
    if ($job['kind'] === 'order_staff') {
        return [
            'recipient' => $settings['recipient'],
            'subject' => 'Новый заказ №' . $number,
            'body' => "Получен заказ на доставку №{$number}.\nОткройте раздел «Заказы» в админке, чтобы посмотреть состав и связаться с клиентом.",
        ];
    }
    $order = getOrderMailData($database, $number);
    if ($order === []) {
        return [];
    }
    $title = 'Подтвердили заказ №' . $number;
    $nextStep = 'Если у вас есть вопросы по доставке, свяжитесь с кофейней.';
    $items = [];
    foreach ($order['items'] as $item) {
        $items[] = [
            'name' => $item['name'],
            'details' => ($item['volume'] !== null ? $item['volume'] . ' мл · ' : '')
                . $item['quantity'] . ' × ' . rubles((int) $item['unit_price']),
            'amount' => rubles((int) $item['quantity'] * (int) $item['unit_price']),
        ];
    }
    $subtotal = rubles((int) $order['subtotal']);
    $delivery = $order['delivery_fee'] === null ? null : rubles((int) $order['delivery_fee']);
    $total = rubles((int) $order['subtotal'] + (int) $order['delivery_fee']);
    $lines = ['Кофейня «Зёрна»', $title, '', $nextStep, '', 'Состав заказа'];
    foreach ($items as $item) {
        $lines[] = $item['name'] . ' (' . $item['details'] . ') — ' . $item['amount'];
    }
    $lines[] = '';
    $lines[] = 'Позиции: ' . $subtotal;
    if ($delivery !== null) {
        $lines[] = 'Доставка: ' . $delivery;
    }
    $lines[] = 'Итого: ' . $total;

    ob_start();
    try {
        render('mail/order-customer', compact('title', 'nextStep', 'items', 'subtotal', 'delivery', 'total'));
        $html = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    return ['recipient' => $order['email'], 'subject' => $title, 'body' => implode("\n", $lines), 'html' => $html];
}
