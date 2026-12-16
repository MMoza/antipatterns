<?php

declare(strict_types=1);

namespace AntiPatterns\Security\solution;

use PDO;

/**
 * ProductRepository - Consultas del catalogo.
 */
final class ProductRepository
{
    public function __construct(
        private readonly PDO $db,
    ) {}

    /** La consulta es fija. El texto viaja aparte, en execute(). */
    public function search(string $text): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, price
             FROM products
             WHERE name LIKE :text'
        );
        $stmt->execute(['text' => "%$text%"]);

        return $stmt->fetchAll();
    }

    /** Solo se puede ordenar por las opciones de ProductSort. */
    public function list(ProductSort $sort): array
    {
        return $this->db->query(
            "SELECT id, name, price
             FROM products
             ORDER BY {$sort->column()}"
        )->fetchAll();
    }
}
