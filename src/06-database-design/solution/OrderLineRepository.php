<?php

declare(strict_types=1);

namespace AntiPatterns\DatabaseDesign\solution;

use PDO;

/**
 * OrderLineRepository - Lee y guarda las lineas en grupo, nunca una a una.
 */
final class OrderLineRepository
{
    public function __construct(
        private readonly PDO $db,
    ) {}

    /** Las lineas de todos los pedidos, con su producto, en una consulta. */
    public function ofOrders(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }

        $marks = implode(', ', array_fill(0, count($orderIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT l.order_id, p.name AS product, l.quantity
             FROM order_lines l
             JOIN products p ON p.id = l.product_id
             WHERE l.order_id IN ($marks)
             ORDER BY l.id"
        );
        $stmt->execute($orderIds);

        return $this->groupByOrder($stmt->fetchAll());
    }

    /** Cada linea va con su pedido. Se hace en memoria, sin consultas. */
    private function groupByOrder(array $rows): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $groups[$row['order_id']][] = [
                'product' => $row['product'],
                'quantity' => $row['quantity'],
            ];
        }

        return $groups;
    }

    /** Un solo INSERT: se guardan todas las lineas o ninguna. */
    public function saveAll(int $orderId, array $lines): void
    {
        if ($lines === []) {
            return;
        }

        $marks = implode(', ', array_fill(0, count($lines), '(?, ?, ?)'));
        $values = [];
        foreach ($lines as $line) {
            array_push($values, $orderId, $line['product_id'], $line['quantity']);
        }

        $this->db
            ->prepare("INSERT INTO order_lines (order_id, product_id, quantity) VALUES $marks")
            ->execute($values);
    }
}
