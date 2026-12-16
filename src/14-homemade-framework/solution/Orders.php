<?php

declare(strict_types=1);

namespace AntiPatterns\HomemadeFramework\solution;

use AntiPatterns\HomemadeFramework\OrderNotFound;
use PDO;

/**
 * Los pedidos de la tienda. No sabe que framework hay fuera: se le pide y contesta.
 */
class Orders
{
    public function __construct(private PDO $db)
    {
    }

    public function ofCustomer(int $customerId): array
    {
        $query = $this->db->prepare('SELECT * FROM orders WHERE customer_id = ? ORDER BY id');
        $query->execute([$customerId]);

        return $query->fetchAll();
    }

    public function find(int $orderId, int $customerId): array
    {
        $query = $this->db->prepare('SELECT * FROM orders WHERE id = ? AND customer_id = ?');
        $query->execute([$orderId, $customerId]);

        return $query->fetch() ?: throw new OrderNotFound("No existe el pedido $orderId");
    }

    public function cancel(int $orderId, int $customerId): void
    {
        $query = $this->db->prepare(
            "UPDATE orders SET status = 'cancelled' WHERE id = ? AND customer_id = ?"
        );
        $query->execute([$orderId, $customerId]);

        // Si no ha cambiado nada, se dice
        if ($query->rowCount() === 0) {
            throw new OrderNotFound("No existe el pedido $orderId");
        }
    }
}
