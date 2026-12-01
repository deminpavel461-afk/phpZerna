<?php

declare(strict_types=1);

function sendOrderResponse(int $status, array $data): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($status < 300 ? ['success' => true, 'data' => $data] : ['success' => false] + $data, JSON_UNESCAPED_UNICODE);
}

function acceptDeliveryOrder(): void
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || getenv('ZERNA_HTTPS') === '1';
    $site = ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '');
    if (isset($_SERVER['HTTP_SEC_FETCH_SITE']) && $_SERVER['HTTP_SEC_FETCH_SITE'] !== 'same-origin'
        || isset($_SERVER['HTTP_ORIGIN']) && $_SERVER['HTTP_ORIGIN'] !== $site) {
        sendOrderResponse(403, ['errors' => ['form' => 'Откройте форму заказа на сайте кофейни.']]);
        return;
    }
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0])) !== 'application/json') {
        sendOrderResponse(415, ['errors' => ['form' => 'Не удалось прочитать формат заказа.']]);
        return;
    }
    $limit = 32768;
    $body = file_get_contents('php://input', false, null, 0, $limit + 1);
    if ($body === false || strlen($body) > $limit) {
        sendOrderResponse(413, ['errors' => ['form' => 'Заказ слишком большой. Сократите комментарий или состав.']]);
        return;
    }

    try {
        $database = openDatabase();
        $now = time();
        $client = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'local');
        if (!reserveOrderAttempt($database, $client, $now)) {
            sendOrderResponse(429, ['errors' => ['form' => 'Слишком много попыток. Повторите отправку через несколько минут.']]);
            return;
        }
        $input = json_decode($body, true, 16);
        if (!is_array($input) || array_is_list($input)) {
            sendOrderResponse(400, ['errors' => ['form' => 'Не удалось прочитать заказ.']]);
            return;
        }
        [$key, $order, $errors] = validateDeliveryOrder($input);
        if ($errors) {
            sendOrderResponse(422, ['errors' => $errors]);
            return;
        }
        [$status, $data] = createDeliveryOrder($database, $key, $order, $now);
        sendOrderResponse($status, $data);
    } catch (Throwable $error) {
        error_log('Delivery order could not be processed (' . get_class($error) . ').');
        sendOrderResponse(503, ['errors' => ['form' => 'Сервис заказов временно недоступен. Повторите отправку.']]);
    }
}
