<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\application\layered\data;

use PDO;

/**
 * Capa de datos: el unico sitio que sabe que los productos estan en una tabla.
 */
final class ProductTable
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array{price: float, stock: int}|null */
    public function find(int $id): ?array
    {
        // El SQL solo aparece en esta capa
        $statement = $this->db->prepare('SELECT price, stock FROM products WHERE id = ?');
        $statement->execute([$id]);
        $row = $statement->fetch();

        return $row === false ? null : ['price' => (float) $row['price'], 'stock' => (int) $row['stock']];
    }

    public function takeFromStock(int $id, int $quantity): void
    {
        $this->db->prepare('UPDATE products SET stock = stock - ? WHERE id = ?')->execute([$quantity, $id]);
    }
}
