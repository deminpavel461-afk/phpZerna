<?php

declare(strict_types=1);

function parseOrderDate(string $input): ?DateTimeImmutable
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $input)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $input, new DateTimeZone('Europe/Moscow'));
    return $date && $date->format('Y-m-d') === $input ? $date : null;
}

function displayOrderTime(int $timestamp): string
{
    return (new DateTimeImmutable('@' . $timestamp))->setTimezone(new DateTimeZone('Europe/Moscow'))->format('d.m.Y H:i');
}

function showAdminOrders(PDO $database): void
{
    if (($_GET['view'] ?? null) === 'board') {
        showAdminOrderBoard($database);
        return;
    }
    $numberInput = filter_input(INPUT_GET, 'number', FILTER_UNSAFE_RAW) ?? '';
    $number = filter_var($numberInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    $options = ['all' => 'Все заказы', 'history' => 'Завершённые'] + orderStatusLabels();
    $status = filter_input(INPUT_GET, 'status', FILTER_UNSAFE_RAW);
    $status = is_string($status) && isset($options[$status]) ? $status : ($number ? 'all' : 'new');
    $fromInput = filter_input(INPUT_GET, 'from', FILTER_UNSAFE_RAW) ?? '';
    $toInput = filter_input(INPUT_GET, 'to', FILTER_UNSAFE_RAW) ?? '';
    $from = is_string($fromInput) ? parseOrderDate($fromInput) : null;
    $to = is_string($toInput) ? parseOrderDate($toInput) : null;
    $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
    $errors = [];
    if ($numberInput !== '' && !$number) {
        $errors['order-number'] = 'Укажите номер заказа целым числом.';
    }
    if ($fromInput !== '' && !$from) {
        $errors['orders-from'] = 'Проверьте начало периода.';
    }
    if ($toInput !== '' && (!$to || ($from && $from > $to))) {
        $errors['orders-to'] = 'Проверьте конец периода.';
    }

    [$orders, $page, $pages] = $errors ? [[], 1, 1] : listOrders($database, $status, $number, $from?->getTimestamp(),
        $to?->modify('+1 day')->getTimestamp(), $page);
    foreach ($orders as &$order) {
        $order['display_time'] = displayOrderTime((int) $order['created_at']);
    }
    unset($order);
    $query = ['status' => $status, 'from' => $from?->format('Y-m-d'), 'to' => $to?->format('Y-m-d'), 'number' => $number];
    $pageUrl = static fn (int $page): string => '/admin/orders?' . http_build_query($query + ['page' => $page]);
    showAdmin($database, 'orders', 'Заказы', [
        'section' => 'orders', 'status' => $status, 'options' => $options, 'orders' => $orders, 'query' => $query,
        'pageNumber' => $page, 'pageCount' => $pages, 'errors' => $errors,
        'previousUrl' => $page > 1 ? $pageUrl($page - 1) : null,
        'nextUrl' => $page < $pages ? $pageUrl($page + 1) : null,
    ]);
}

function showAdminOrderBoard(PDO $database): void
{
    $statuses = orderStatusLabels();
    $columns = [];
    foreach ($statuses as $status => $label) {
        $next = nextOrderStatus($status);
        if ($next !== null) {
            $columns[$status] = ['label' => $label, 'next' => $next, 'orders' => []];
        }
    }
    foreach (listActiveOrders($database, array_keys($columns)) as $order) {
        $order['display_time'] = displayOrderTime((int) $order['created_at']);
        $columns[$order['status']]['orders'][] = $order;
    }
    $feedback = $_SESSION['order_board_error'] ?? '';
    unset($_SESSION['order_board_error']);
    showAdmin($database, 'orders-board', 'Заказы', [
        'section' => 'orders', 'columns' => $columns, 'statuses' => $statuses, 'feedback' => $feedback,
    ]);
}

function showAdminOrder(PDO $database, int $id, string $method): void
{
    $fromBoard = ($_GET['from'] ?? null) === 'board';
    $baseUrl = '/admin/orders/' . $id;
    $url = $baseUrl . ($fromBoard ? '?from=board' : '');
    $cancel = ($_GET['cancel'] ?? null) === '1';
    $errors = [];
    $feedback = '';
    $drafts = ['order-note' => '', 'cancel-reason' => ''];
    $result = 200;
    if ($method === 'POST') {
        [$valid, $revision, $status, $field, $message, $errors] = validateOrderEvent();
        $returnToBoard = ($_POST['return_view'] ?? null) === 'board' && $status !== null;
        $drafts[$field] = mb_check_encoding($message, 'UTF-8') ? mb_substr($message, 0, 500) : '';
        $cancel = $status === 'cancelled';
        if ($valid && !$errors) {
            $result = saveOrderEvent($database, $id, $revision, $status, $message, time());
            if ($result === 200) {
                $_SESSION['notice'] = $status === null ? 'Заметка сохранена.' : 'Статус заказа обновлён.';
                $anchor = nextOrderStatus($status ?? '') !== null ? '#order-' . $id : '';
                redirect($returnToBoard ? '/admin/orders?view=board' . $anchor : $url);
            }
        } else {
            $result = 422;
        }
        $feedback = match ($result) {
            409 => 'Заказ изменился. Проверьте текущий статус и повторите действие.',
            422 => $errors ? '' : 'Действие недоступно. Проверьте текущий статус заказа.',
            default => '',
        };
        if ($returnToBoard) {
            $_SESSION['order_board_error'] = $feedback ?: 'Заказ недоступен. Проверьте доску и повторите действие.';
            redirect('/admin/orders?view=board#order-' . $id);
        }
    }

    $order = getOrder($database, $id);
    if (!$order) {
        http_response_code(404);
        showAdmin($database, 'error', 'Заказ не найден', ['section' => 'orders', 'message' => 'Откройте заказ из списка.']);
        return;
    }
    $next = nextOrderStatus($order['status']);
    $emailSeparator = strrpos($order['email'], '@');
    $order['email_href'] = rawurlencode(substr($order['email'], 0, $emailSeparator)) . substr($order['email'], $emailSeparator);
    $order['display_time'] = displayOrderTime((int) $order['created_at']);
    foreach ($order['events'] as &$event) {
        $event['display_time'] = displayOrderTime((int) $event['created_at']);
    }
    unset($event);
    http_response_code($result);
    showAdmin($database, 'order', 'Заказ №' . $id, [
        'section' => 'orders', 'order' => $order, 'statuses' => orderStatusLabels(), 'nextStatus' => $next,
        'orderUrl' => $url, 'confirmCancel' => $cancel && $next !== null, 'feedback' => $feedback,
        'fromBoard' => $fromBoard, 'cancelUrl' => $baseUrl . '?' . ($fromBoard ? 'from=board&' : '') . 'cancel=1#cancel-reason',
        'drafts' => $drafts, 'errors' => $errors,
    ]);
}
