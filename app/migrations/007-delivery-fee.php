<?php

declare(strict_types=1);

return [
    'title' => 'Тариф доставки',
    'description' => 'Добавляет поле тарифа доставки к заказам.',
    'apply' => static function (PDO $database): void {
        addMigrationColumn($database, 'orders', 'delivery_fee', 'INTEGER CHECK (delivery_fee >= 0)');
    },
];
