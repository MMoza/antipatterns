<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\application\layered\data;

use PDO;

/**
 * Capa de datos: guarda los pedidos.
 */
final class OrderTable
{
    public function __construct(private PDO $db)
    {
    }

    public function insert(int $productId, int $quantity, float $total): int
    {
        $this->db
            ->prepare('INSERT INTO orders (product_id, quantity, total) VALUES (?, ?, ?)')
            ->execute([$productId, $quantity, $total]);

        return (int) $this->db->lastInsertId();
    }
}
