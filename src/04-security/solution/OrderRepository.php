<?php

declare(strict_types=1);

namespace AntiPatterns\Security\solution;

use PDO;

/**
 * OrderRepository - Pedidos de un cliente.
 */
final class OrderRepository
{
    public function __construct(
        private readonly PDO $db,
    ) {}

    /** El numero de pedido es un int: un texto no llega a la consulta. */
    public function find(int $customerId, int $orderId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, customer_id, total
             FROM orders
             WHERE customer_id = :customer AND id = :order'
        );
        $stmt->execute(['customer' => $customerId, 'order' => $orderId]);
        $order = $stmt->fetch();

        return $order ?: null;
    }
}
