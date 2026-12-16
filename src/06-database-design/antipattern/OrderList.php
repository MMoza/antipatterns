<?php

declare(strict_types=1);

namespace AntiPatterns\DatabaseDesign\antipattern;

use PDO;

/**
 * OrderList - Antipatron: N+1 Query Patterns in Loops.
 *
 * Una consulta trae la lista y despues se hace otra por cada elemento:
 *
 * - recent(): una consulta por pedido para el cliente y otra para las lineas
 * - recent(): una consulta por linea, aunque el producto se repita
 * - unpaid(): la consulta esta escondida dentro de isPaid()
 * - saveLines(): un INSERT por cada linea
 */
class OrderList
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // #45 Con 20 pedidos de 3 lineas: 1 + 20 + 20 + 60 = 101 consultas
    public function recent(int $limit): array
    {
        $stmt = $this->db->prepare('SELECT id, customer_id FROM orders ORDER BY id DESC LIMIT :limit');
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $orders = [];
        foreach ($stmt->fetchAll() as $row) {
            // Una consulta por pedido para saber el nombre del cliente
            $customer = $this->db->prepare('SELECT name FROM customers WHERE id = :id');
            $customer->execute(['id' => $row['customer_id']]);

            $order = [
                'id' => $row['id'],
                'customer' => $customer->fetchColumn(),
                'lines' => [],
            ];

            // Otra consulta por pedido para sus lineas
            $lines = $this->db->prepare('SELECT product_id, quantity FROM order_lines WHERE order_id = :id ORDER BY id');
            $lines->execute(['id' => $row['id']]);

            foreach ($lines->fetchAll() as $line) {
                // Un bucle dentro de otro: una consulta por cada linea
                $product = $this->db->prepare('SELECT name FROM products WHERE id = :id');
                $product->execute(['id' => $line['product_id']]);

                $order['lines'][] = [
                    'product' => $product->fetchColumn(),
                    'quantity' => $line['quantity'],
                ];
            }

            $orders[] = $order;
        }

        return $orders;
    }

    // #45 Parece un filtro en memoria, pero hace una consulta por pedido
    public function unpaid(): array
    {
        $stmt = $this->db->prepare('SELECT id FROM orders ORDER BY id');
        $stmt->execute();
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

        return array_values(array_filter($ids, fn(int $id): bool => !$this->isPaid($id)));
    }

    private function isPaid(int $orderId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM payments WHERE order_id = :id');
        $stmt->execute(['id' => $orderId]);

        return $stmt->fetchColumn() > 0;
    }

    // #45 Un INSERT por linea: si falla uno, los anteriores ya estan guardados
    public function saveLines(int $orderId, array $lines): void
    {
        foreach ($lines as $line) {
            $stmt = $this->db->prepare(
                'INSERT INTO order_lines (order_id, product_id, quantity) VALUES (:order, :product, :quantity)'
            );
            $stmt->execute([
                'order' => $orderId,
                'product' => $line['product_id'],
                'quantity' => $line['quantity'],
            ]);
        }
    }
}
