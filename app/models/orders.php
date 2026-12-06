<?php

declare(strict_types=1);

const ORDER_DELIVERY_FEE = 200;
const ORDER_MINIMUM_SUBTOTAL = 1000;
const ORDER_DELIVERY_RADIUS_KM = 20;
const ORDER_RETENTION_DAYS = 30;

function reserveOrderAttempt(PDO $database, string $client, int $now): bool
{
    $database->prepare('DELETE FROM order_request_limits WHERE expires <= ?')->execute([$now]);
    $statement = $database->prepare('INSERT INTO order_request_limits (client, attempts, expires) VALUES (?, 1, ?)
        ON CONFLICT (client) DO UPDATE SET attempts = attempts + 1 WHERE attempts < 20');
    $statement->execute([$client, $now + 600]);
    return $statement->rowCount() === 1;
}

function createDeliveryOrder(PDO $database, string $key, array $order, int $now): array
{
    $fingerprint = hash('sha256', json_encode($order, JSON_THROW_ON_ERROR));
    $database->exec('BEGIN IMMEDIATE');
    try {
        $result = persistDeliveryOrder($database, $key, $fingerprint, $order, $now);
        $database->exec('COMMIT');
        return $result;
    } catch (Throwable $error) {
        $database->exec('ROLLBACK');
        throw $error;
    }
}

function persistDeliveryOrder(PDO $database, string $key, string $fingerprint, array $order, int $now): array
{
    $previous = $database->prepare('SELECT id, request_hash FROM orders WHERE request_key = ?');
    $previous->execute([$key]);
    $saved = $previous->fetch();
    if ($saved) {
        return hash_equals($saved['request_hash'], $fingerprint)
            ? [200, ['number' => (int) $saved['id']]]
            : [409, ['errors' => ['form' => 'Этот запрос уже использован для другого заказа. Проверьте данные и повторите отправку.']]];
    }

    $find = $database->prepare('SELECT name, price,
        EXISTS (SELECT 1 FROM menu_variants WHERE item_id = items.id) AS has_variants,
        (SELECT price FROM menu_variants WHERE item_id = items.id AND volume = :volume) AS variant_price
        FROM items WHERE id = :id AND visible = 1 AND available = 1');
    $subtotal = 0;
    $rows = [];
    $changes = [];
    foreach ($order['items'] as $item) {
        $find->bindValue(':id', $item['id'], PDO::PARAM_INT);
        $find->bindValue(':volume', $item['volume'], $item['volume'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $find->execute();
        $product = $find->fetch();
        $find->closeCursor();
        $price = $product ? ($product['has_variants'] ? $product['variant_price'] : ($item['volume'] === null ? $product['price'] : null)) : null;
        if ($price === null || (int) $price !== $item['price']) {
            $changes[] = ['id' => $item['id'], 'volume' => $item['volume'], 'price' => $price === null ? null : (int) $price];
        }
        if ($price !== null) {
            $subtotal += (int) $price * $item['quantity'];
            $rows[] = [$item['id'], $product['name'], $item['volume'], (int) $price, $item['quantity']];
        }
    }
    if ($changes) {
        return [409, ['errors' => ['items' => 'Меню изменилось. Проверьте корзину и снова отправьте заказ.'], 'changes' => $changes]];
    }

    if ($subtotal < ORDER_MINIMUM_SUBTOTAL) {
        return [422, ['errors' => ['items' => 'Добавьте товары на сумму не менее '
            . number_format(ORDER_MINIMUM_SUBTOTAL, 0, ',', ' ') . ' ₽ без учёта доставки.']]];
    }

    $database->prepare('INSERT INTO orders
        (request_key, request_hash, first_name, last_name, phone, email, address, comment, subtotal, delivery_fee, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([
            $key, $fingerprint, $order['first_name'], $order['last_name'], $order['phone'],
            $order['email'], $order['address'], $order['comment'], $subtotal, ORDER_DELIVERY_FEE, $now,
        ]);
    $number = (int) $database->lastInsertId();
    $insert = $database->prepare('INSERT INTO order_items (order_id, item_id, name, volume, unit_price, quantity) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($rows as $row) {
        $insert->execute([$number, ...$row]);
    }
    $database->prepare("INSERT INTO order_events (order_id, status, created_at) VALUES (?, 'new', ?)")->execute([$number, $now]);
    queueDeliveryStaffMail($database, $number, $now);
    return [201, ['number' => $number]];
}

function orderStatusLabels(): array
{
    return [
        'new' => 'Новый', 'confirmed' => 'Подтверждён', 'preparing' => 'В обработке',
        'courier' => 'Передан курьеру', 'delivered' => 'Доставлен', 'cancelled' => 'Отменён',
    ];
}

function nextOrderStatus(string $status): ?string
{
    return match ($status) {
        'new' => 'confirmed',
        'confirmed' => 'preparing',
        'preparing' => 'courier',
        'courier' => 'delivered',
        default => null,
    };
}

function countNewOrders(PDO $database): int
{
    return (int) $database->query("SELECT count(*) FROM orders WHERE status = 'new'")->fetchColumn();
}

function pruneExpiredOrders(PDO $database, int $now, bool $apply): int
{
    $cutoff = $now - ORDER_RETENTION_DAYS * 86400;
    if ($apply) {
        $database->exec('PRAGMA secure_delete = ON');
    }
    $statement = $database->prepare($apply
        ? 'DELETE FROM orders WHERE created_at <= ?'
        : 'SELECT count(*) FROM orders WHERE created_at <= ?');
    $statement->execute([$cutoff]);
    return $apply ? $statement->rowCount() : (int) $statement->fetchColumn();
}

function listOrders(PDO $database, string $status, ?int $number, ?int $from, ?int $until, int $page, bool $newestFirst = false): array
{
    $where = [];
    $params = [];
    if ($number !== null) {
        $where[] = 'id = ?';
        $params[] = $number;
    }
    if ($status === 'history') {
        $where[] = "status IN ('delivered', 'cancelled')";
    } elseif ($status !== 'all') {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    if ($from !== null) {
        $where[] = 'created_at >= ?';
        $params[] = $from;
    }
    if ($until !== null) {
        $where[] = 'created_at < ?';
        $params[] = $until;
    }
    $filter = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $count = $database->prepare('SELECT count(*) FROM orders' . $filter);
    $count->execute($params);
    $pageSize = 25;
    $pages = max(1, (int) ceil($count->fetchColumn() / $pageSize));
    $page = min($page, $pages);
    $sort = $status === 'new' && !$newestFirst ? 'created_at ASC, id ASC' : 'created_at DESC, id DESC';
    $rows = $database->prepare('SELECT id, first_name, last_name, subtotal, delivery_fee, status, created_at FROM orders'
        . $filter . ' ORDER BY ' . $sort . ' LIMIT ? OFFSET ?');
    $rows->execute([...$params, $pageSize, ($page - 1) * $pageSize]);
    return [$rows->fetchAll(), $page, $pages];
}

function listActiveOrders(PDO $database, array $statuses): array
{
    $placeholders = implode(', ', array_fill(0, count($statuses), '?'));
    $statement = $database->prepare('SELECT id, first_name, last_name, subtotal, delivery_fee, status, revision, created_at
        FROM orders WHERE status IN (' . $placeholders . ') ORDER BY created_at, id');
    $statement->execute($statuses);
    return $statement->fetchAll();
}

function getOrderSummary(PDO $database, DateTimeImmutable $day): array
{
    $active = $database->query("SELECT status, COUNT(*) FROM orders
        WHERE status IN ('new', 'confirmed', 'preparing', 'courier') GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
    $active = array_replace(['new' => 0, 'confirmed' => 0, 'preparing' => 0, 'courier' => 0], $active);

    $delivered = $database->prepare("SELECT COUNT(*) AS count, COALESCE(SUM(subtotal + COALESCE(delivery_fee, 0)), 0) AS total
        FROM orders JOIN (SELECT DISTINCT order_id FROM order_events
            WHERE status = 'delivered' AND created_at >= ? AND created_at < ?) AS deliveries ON deliveries.order_id = orders.id");
    $delivered->execute([$day->getTimestamp(), $day->modify('+1 day')->getTimestamp()]);

    $ranges = [];
    $start = $day->modify('-6 days');
    for ($i = 0; $i < 7; $i++) {
        $end = $start->modify('+1 day');
        array_push($ranges, $start->format('d.m'), $start->getTimestamp(), $end->getTimestamp());
        $start = $end;
    }
    $series = $database->prepare('WITH days(label, start, finish) AS (VALUES (?, ?, ?), (?, ?, ?), (?, ?, ?),
        (?, ?, ?), (?, ?, ?), (?, ?, ?), (?, ?, ?))
        SELECT days.label, COUNT(orders.id) FROM days LEFT JOIN orders
        ON orders.created_at >= days.start AND orders.created_at < days.finish
        GROUP BY days.start, days.label ORDER BY days.start');
    $series->execute($ranges);

    return ['active' => $active, 'delivered' => $delivered->fetch(), 'series' => $series->fetchAll(PDO::FETCH_KEY_PAIR)];
}

function getOrderItems(PDO $database, int $id): array
{
    $items = $database->prepare('SELECT name, volume, unit_price, quantity FROM order_items WHERE order_id = ? ORDER BY id');
    $items->execute([$id]);
    return $items->fetchAll();
}

function getOrder(PDO $database, int $id): array|false
{
    $database->beginTransaction();
    try {
        $statement = $database->prepare('SELECT id, first_name, last_name, phone, email, address, comment, subtotal, delivery_fee,
            status, revision, created_at FROM orders WHERE id = ?');
        $statement->execute([$id]);
        $order = $statement->fetch();
        if ($order) {
            $order['items'] = getOrderItems($database, $id);
            $events = $database->prepare('SELECT status, message, created_at FROM order_events WHERE order_id = ? ORDER BY id');
            $events->execute([$id]);
            $order['events'] = $events->fetchAll();
        }
        $database->commit();
        return $order;
    } catch (Throwable $error) {
        $database->rollBack();
        throw $error;
    }
}

function saveOrderEvent(PDO $database, int $id, int $revision, ?string $status, string $message, int $now): int
{
    $database->exec('BEGIN IMMEDIATE');
    try {
        $statement = $database->prepare('SELECT revision, status, email FROM orders WHERE id = ?');
        $statement->execute([$id]);
        $order = $statement->fetch();
        $httpStatus = 200;
        if (!$order) {
            $httpStatus = 404;
        } elseif ((int) $order['revision'] !== $revision) {
            $httpStatus = 409;
        } elseif ($status !== null
            && (nextOrderStatus($order['status']) === null || ($status !== 'cancelled' && $status !== nextOrderStatus($order['status'])))) {
            $httpStatus = 422;
        } else {
            $database->prepare('UPDATE orders SET status = ?, revision = revision + 1 WHERE id = ?')
                ->execute([$status ?? $order['status'], $id]);
            $database->prepare('INSERT INTO order_events (order_id, status, message, created_at) VALUES (?, ?, ?, ?)')
                ->execute([$id, $status, $message, $now]);
            if ($status === 'confirmed') {
                queueConfirmedCustomerMail($database, $id, $order['email'], $now);
            }
        }
        $database->exec('COMMIT');
        return $httpStatus;
    } catch (Throwable $error) {
        $database->exec('ROLLBACK');
        throw $error;
    }
}
