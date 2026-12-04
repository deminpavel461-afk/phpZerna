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
    if (($_GET['view'] ?? null) === 'summary') {
        showAdminOrderSummary($database);
        return;
    }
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
    $listQuery = $query + ['page' => $page];
    $ids = array_map('intval', array_column($orders, 'id'));
    $requested = filter_input(INPUT_GET, 'selected', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $selectedId = in_array($requested, $ids, true) ? $requested : ($ids[0] ?? null);
    $selectedOrder = $selectedId === null ? false : getOrder($database, $selectedId);
    $preview = $selectedOrder ? adminOrderViewData(
        $selectedOrder,
        '/admin/orders/' . $selectedId . '?' . http_build_query(['origin' => 'list', 'inline' => 1] + $listQuery),
        $pageUrl($page)
    ) : null;
    showAdmin($database, 'orders', 'Заказы', [
        'section' => 'orders', 'status' => $status, 'options' => $options, 'orders' => $orders, 'query' => $query,
        'listQuery' => $listQuery, 'selectedId' => $preview ? $selectedId : null, 'preview' => $preview,
        'pageNumber' => $page, 'pageCount' => $pages, 'errors' => $errors,
        'previousUrl' => $page > 1 ? $pageUrl($page - 1) : null,
        'nextUrl' => $page < $pages ? $pageUrl($page + 1) : null,
    ]);
}

function showAdminOrderSummary(PDO $database): void
{
    $date = is_string($_GET['date'] ?? null) ? parseOrderDate($_GET['date']) : null;
    $numberInput = $_GET['number'] ?? '';
    $number = filter_var($numberInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    $errors = [];
    if (isset($_GET['date']) && $date === null) {
        $errors['summary-date'] = 'Укажите дату в календаре.';
    }
    if ($numberInput !== '' && $number === null) {
        $errors['summary-number'] = 'Укажите номер заказа целым числом.';
    }
    $date ??= new DateTimeImmutable('today', new DateTimeZone('Europe/Moscow'));
    $statuses = ['all' => 'Все статусы'] + orderStatusLabels();
    $status = is_string($_GET['status'] ?? null) && isset($statuses[$_GET['status']]) ? $_GET['status'] : 'all';
    $orders = [];
    if (!isset($errors['summary-number'])) {
        [$latest] = listOrders($database, $status, $number, null, null, 1, newestFirst: true);
        $orders = array_slice($latest, 0, 6);
    }
    foreach ($orders as &$order) {
        $order['display_time'] = displayOrderTime((int) $order['created_at']);
    }
    unset($order);

    showAdmin($database, 'orders-summary', 'Сводка заказов', [
        'section' => 'orders', 'date' => $date->format('Y-m-d'), 'dateLabel' => $date->format('d.m.Y'),
        'summary' => getOrderSummary($database, $date), 'statuses' => $statuses, 'status' => $status,
        'orders' => $orders, 'number' => $number, 'errors' => $errors,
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
    $stage = is_string($_GET['stage'] ?? null) && isset($columns[$_GET['stage']]) ? $_GET['stage'] : 'new';
    showAdmin($database, 'orders-board', 'Заказы', [
        'section' => 'orders', 'columns' => $columns, 'statuses' => $statuses, 'feedback' => $feedback, 'stage' => $stage,
    ]);
}

function showAdminOrder(PDO $database, int $id, string $method): void
{
    $fromBoard = ($_GET['from'] ?? null) === 'board';
    $baseUrl = '/admin/orders/' . $id;
    $context = [];
    $returnQuery = [];
    $returnLabel = 'К списку заказов';
    if ($fromBoard) {
        $context = ['from' => 'board'];
        $returnQuery = ['view' => 'board'];
        $returnLabel = 'К доске заказов';
    } elseif (($_GET['origin'] ?? null) === 'list') {
        $returnQuery = array_filter(array_intersect_key($_GET, array_flip(['status', 'from', 'to', 'number', 'page'])), 'is_string');
        $context = ['origin' => 'list'] + $returnQuery;
        if (($_GET['inline'] ?? null) === '1') {
            $context['inline'] = '1';
        }
    } elseif (($_GET['from'] ?? null) === 'summary') {
        $returnQuery = ['view' => 'summary'] + array_filter(array_intersect_key($_GET, array_flip(['date', 'status', 'number'])), 'is_string');
        $context = ['from' => 'summary'] + array_diff_key($returnQuery, ['view' => true]);
        $returnLabel = 'К сводке заказов';
    }
    $url = $baseUrl . ($context ? '?' . http_build_query($context) : '');
    $returnUrl = '/admin/orders' . ($returnQuery ? '?' . http_build_query($returnQuery) : '');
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
                if ($returnToBoard) {
                    redirect(orderBoardReturnUrl($status, $id));
                }
                if (($context['origin'] ?? null) === 'list' && ($_GET['inline'] ?? null) === '1') {
                    redirect('/admin/orders?' . http_build_query($returnQuery + ['selected' => $id]));
                }
                redirect($url);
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
            $current = getOrder($database, $id);
            redirect(orderBoardReturnUrl($current['status'] ?? 'new', $id));
        }
    }

    $order = getOrder($database, $id);
    if (!$order) {
        http_response_code(404);
        showAdmin($database, 'error', 'Заказ не найден', ['section' => 'orders', 'message' => 'Откройте заказ из списка.']);
        return;
    }
    if ($fromBoard) {
        $returnUrl = orderBoardReturnUrl($order['status'], $id);
    }
    $data = adminOrderViewData($order, $url, $returnUrl);
    http_response_code($result);
    showAdmin($database, 'order', 'Заказ №' . $id, [
        'section' => 'orders', 'confirmCancel' => $cancel && $data['nextStatus'] !== null,
        'feedback' => $feedback, 'returnLabel' => $returnLabel, 'drafts' => $drafts, 'errors' => $errors,
    ] + $data);
}

function orderBoardReturnUrl(string $status, int $id): string
{
    $active = nextOrderStatus($status) !== null;
    return '/admin/orders?view=board&stage=' . ($active ? $status : 'courier') . ($active ? '#order-' . $id : '');
}

function adminOrderViewData(array $order, string $url, string $returnUrl): array
{
    $emailSeparator = strrpos($order['email'], '@');
    $order['email_href'] = rawurlencode(substr($order['email'], 0, $emailSeparator)) . substr($order['email'], $emailSeparator);
    $order['display_time'] = displayOrderTime((int) $order['created_at']);
    foreach ($order['events'] as &$event) {
        $event['display_time'] = displayOrderTime((int) $event['created_at']);
    }
    unset($event);
    return [
        'order' => $order, 'statuses' => orderStatusLabels(), 'nextStatus' => nextOrderStatus($order['status']),
        'orderUrl' => $url, 'returnUrl' => $returnUrl, 'returnLabel' => 'К списку заказов',
        'cancelUrl' => $url . (str_contains($url, '?') ? '&' : '?') . 'cancel=1#cancel-reason',
        'drafts' => ['order-note' => '', 'cancel-reason' => ''], 'feedback' => '', 'confirmCancel' => false, 'errors' => [],
    ];
}
