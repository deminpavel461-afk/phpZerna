<?php

declare(strict_types=1);

function showPrivacyPolicy(): void
{
    $policy = [
        'operator' => 'Демин Павел Анатольевич',
        'address' => 'Санкт-Петербург, проспект Художников, 43/14',
        'contact' => '+7 (953) 690-29-47',
        'order_retention' => ORDER_RETENTION_DAYS . ' календарных дней с даты оформления заказа',
        'backup_retention' => ORDER_RETENTION_DAYS . ' календарных дней с даты создания копии',
        'effective_date' => '1 декабря 2026 года',
    ];
    foreach (['operator', 'address', 'contact', 'effective_date'] as $field) {
        $configured = getenv('ZERNA_PRIVACY_' . strtoupper($field));
        if ($configured !== false && trim($configured) !== '') {
            $policy[$field] = trim($configured);
        }
    }
    $phoneHref = preg_match('/^\+?[0-9() .-]+$/D', $policy['contact'])
        ? preg_replace('/[^+\d]/', '', $policy['contact']) : null;
    render('privacy', compact('policy', 'phoneHref'));
}
