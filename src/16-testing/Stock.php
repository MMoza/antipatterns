<?php

declare(strict_types=1);

namespace AntiPatterns\Testing;

use PDO;

class Stock
{
    public function __construct(private PDO $db)
    {
    }

    public function remove(int $productId, int $units): void
    {
        $this->db->prepare('UPDATE products SET stock = stock - ? WHERE id = ?')
            ->execute([$units, $productId]);
    }

    public function of(int $productId): int
    {
        $query = $this->db->prepare('SELECT stock FROM products WHERE id = ?');
        $query->execute([$productId]);

        return (int) $query->fetchColumn();
    }
}
