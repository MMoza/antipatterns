<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Catalog;

use PDO;

/**
 * Antipatron #6 - Leaky Abstractions.
 *
 * Parece que esconde la base de datos, pero obliga a conocerla para usarla bien.
 */
class ProductCatalog
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(string $sku): ?array
    {
        $query = $this->db->prepare('SELECT * FROM products WHERE sku = ?');
        $query->execute([$sku]);

        // #6: sale la fila tal cual: prc_cents en centimos, st con un codigo
        return $query->fetch() ?: null;
    }

    /** #6: $where es un trozo de SQL, escrito por quien llama. */
    public function search(string $where): array
    {
        return $this->db->query("SELECT * FROM products WHERE $where")->fetchAll();
    }
}
