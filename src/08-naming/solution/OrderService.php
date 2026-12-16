<?php

declare(strict_types=1);

namespace AntiPatterns\Naming\solution;

use PDO;

/**
 * OrderService - Un metodo por accion. Cada uno dice que hace y que necesita.
 */
final class OrderService
{
    public function __construct(
        private readonly PDO $db,
    ) {}

    public function show(int $orderId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute(['id' => $orderId]);

        return $stmt->fetch() ?: [];
    }

    public function ship(int $orderId): void
    {
        $this->write("UPDATE orders SET status = 'shipped' WHERE id = :id", ['id' => $orderId]);
    }

    public function cancel(int $orderId): void
    {
        $this->write("UPDATE orders SET status = 'cancelled' WHERE id = :id", ['id' => $orderId]);
    }

    public function sendInvoice(int $orderId): void
    {
        $this->write('INSERT INTO invoices (order_id) VALUES (:id)', ['id' => $orderId]);
    }

    public function delete(int $orderId): void
    {
        $this->write('DELETE FROM orders WHERE id = :id', ['id' => $orderId]);
    }

    public function addNote(int $orderId, string $note): void
    {
        $this->write('UPDATE orders SET note = :note WHERE id = :id', ['id' => $orderId, 'note' => $note]);
    }

    public function applyCoupon(int $orderId, int $percent): void
    {
        $this->write('UPDATE orders SET discount = :percent WHERE id = :id', ['id' => $orderId, 'percent' => $percent]);
    }

    private function write(string $sql, array $params): void
    {
        $this->db->prepare($sql)->execute($params);
    }
}
