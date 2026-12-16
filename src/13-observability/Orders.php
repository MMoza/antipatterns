<?php

declare(strict_types=1);

namespace AntiPatterns\Observability;

/** Pedidos inventados. Cada uno tiene su tarjeta, tambien inventada. */
class Orders
{
    public static function order(int $id, string $customer = 'Ana'): array
    {
        return [
            'id' => $id,
            'customer' => $customer,
            'email' => strtolower($customer) . '@example.com',
            'address' => 'Calle Mayor, 1',
            'card' => self::card($id),
            'lines' => [
                ['product' => 'Lampara', 'price' => 25.0, 'units' => 1],
                ['product' => 'Taza', 'price' => 10.0, 'units' => 2],
            ],
        ];
    }

    public static function card(int $orderId): string
    {
        return '0000 0000 0000 ' . str_pad((string) $orderId, 4, '0', STR_PAD_LEFT);
    }
}
