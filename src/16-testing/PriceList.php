<?php

declare(strict_types=1);

namespace AntiPatterns\Testing;

use PDO;

class PriceList
{
    public function __construct(private PDO $db)
    {
    }

    public function of(int $productId): float
    {
        $query = $this->db->prepare('SELECT price FROM products WHERE id = ?');
        $query->execute([$productId]);

        return (float) $query->fetchColumn();
    }
}
