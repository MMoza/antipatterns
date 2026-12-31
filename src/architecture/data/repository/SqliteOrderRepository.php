<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\data\repository;

use PDO;

/**
 * Los pedidos guardados en SQLite. Aqui, y solo aqui, se convierten filas en objetos.
 */
final class SqliteOrderRepository implements OrderRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function get(int $id): Order
    {
        $statement = $this->db->prepare('SELECT id, customer, total, status FROM orders WHERE id = ?');
        $statement->execute([$id]);
        $row = $statement->fetch();

        // Quien llama recibe un pedido, nunca un array con columnas
        return $row === false ? throw OrderNotFound::withId($id) : $this->toOrder($row);
    }

    public function save(Order $order): void
    {
        $this->db
            ->prepare('INSERT OR REPLACE INTO orders (id, customer, total, status) VALUES (?, ?, ?, ?)')
            ->execute([$order->id, $order->customer, $order->total, $order->status()]);
    }

    public function pendingFor(string $customer): array
    {
        $statement = $this->db->prepare(
            "SELECT id, customer, total, status FROM orders WHERE customer = ? AND status = 'pending' ORDER BY id"
        );
        $statement->execute([$customer]);

        return array_map($this->toOrder(...), $statement->fetchAll());
    }

    /** @param array{id: int|string, customer: string, total: float|string, status: string} $row */
    private function toOrder(array $row): Order
    {
        return new Order((int) $row['id'], $row['customer'], (float) $row['total'], $row['status']);
    }
}
