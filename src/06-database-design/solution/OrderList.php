<?php

declare(strict_types=1);

namespace AntiPatterns\DatabaseDesign\solution;

use PDO;

/**
 * OrderList - Las mismas listas, con un numero fijo de consultas.
 */
final class OrderList
{
    public function __construct(
        private readonly PDO $db,
        private readonly OrderLineRepository $lines,
    ) {}

    /** Dos consultas, con 20 pedidos o con 100. */
    public function recent(int $limit): array
    {
        $stmt = $this->db->prepare(
            'SELECT o.id, c.name AS customer
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             ORDER BY o.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $orders = $stmt->fetchAll();

        $lines = $this->lines->ofOrders(array_column($orders, 'id'));

        return array_map(
            fn(array $order): array => [...$order, 'lines' => $lines[$order['id']] ?? []],
            $orders,
        );
    }

    /** La base de datos filtra y devuelve solo los pedidos sin pagar. */
    public function unpaid(): array
    {
        $stmt = $this->db->prepare(
            'SELECT o.id
             FROM orders o
             WHERE NOT EXISTS (SELECT 1 FROM payments p WHERE p.order_id = o.id)
             ORDER BY o.id'
        );
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
