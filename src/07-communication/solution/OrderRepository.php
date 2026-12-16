<?php

declare(strict_types=1);

namespace AntiPatterns\Communication\solution;

use PDO;
use RuntimeException;

/**
 * OrderRepository - Unico sitio con las consultas del pedido.
 */
final class OrderRepository
{
    public function __construct(
        private readonly PDO $db,
    ) {}

    public function find(int $orderId): Order
    {
        $stmt = $this->db->prepare(
            'SELECT c.name AS customer, p.name AS product, l.quantity, p.price
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             JOIN order_lines l ON l.order_id = o.id
             JOIN products p ON p.id = l.product_id
             WHERE o.id = :id'
        );
        $stmt->execute(['id' => $orderId]);
        $rows = $stmt->fetchAll();

        if ($rows === []) {
            throw new RuntimeException("El pedido $orderId no existe");
        }

        return new Order($orderId, $rows[0]['customer'], array_map(
            fn(array $row): OrderLine => new OrderLine($row['product'], $row['quantity'], $row['price']),
            $rows,
        ));
    }
}
