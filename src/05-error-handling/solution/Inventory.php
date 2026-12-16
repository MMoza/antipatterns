<?php

declare(strict_types=1);

namespace AntiPatterns\ErrorHandling\solution;

use AntiPatterns\ErrorHandling\solution\Exceptions\OutOfStock;
use PDO;

/**
 * Inventory - Unidades disponibles de cada producto.
 */
final class Inventory
{
    public function __construct(
        private readonly PDO $db,
    ) {}

    /** @throws OutOfStock */
    public function reserve(int $productId, int $quantity): void
    {
        $stmt = $this->db->prepare(
            'UPDATE products SET stock = stock - :quantity WHERE id = :id AND stock >= :quantity'
        );
        $stmt->execute(['quantity' => $quantity, 'id' => $productId]);

        if ($stmt->rowCount() === 0) {
            throw new OutOfStock();
        }
    }

    public function release(int $productId, int $quantity): void
    {
        $this->db->prepare('UPDATE products SET stock = stock + :quantity WHERE id = :id')
            ->execute(['quantity' => $quantity, 'id' => $productId]);
    }
}
