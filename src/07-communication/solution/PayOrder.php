<?php

declare(strict_types=1);

namespace AntiPatterns\Communication\solution;

use PDO;

/**
 * PayOrder - Marca un pedido como pagado y da los puntos, una sola vez.
 */
final class PayOrder
{
    private const POINTS = 10;

    public function __construct(
        private readonly PDO $db,
    ) {}

    public function pay(int $orderId): void
    {
        $stmt = $this->db->prepare("UPDATE orders SET status = 'paid' WHERE id = :id AND status <> 'paid'");
        $stmt->execute(['id' => $orderId]);

        // Si ya estaba pagado, no hay nada que premiar
        if ($stmt->rowCount() === 0) {
            return;
        }

        $this->db->prepare(
            'UPDATE customers SET points = points + :points
             WHERE id = (SELECT customer_id FROM orders WHERE id = :id)'
        )->execute(['points' => self::POINTS, 'id' => $orderId]);
    }
}
