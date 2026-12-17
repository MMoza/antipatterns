<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Catalog;

use PDO;
use PDOException;
use PDOStatement;

/**
 * El unico sitio que conoce la tabla: sus columnas, los centimos, los codigos y sus errores.
 */
final class DatabaseCatalog implements ProductCatalog
{
    private const ON_SALE = 1;

    public function __construct(private PDO $db)
    {
    }

    public function find(string $sku): ?Product
    {
        $row = $this->run('SELECT * FROM products WHERE sku = ?', [$sku])->fetch();

        return $row ? $this->toProduct($row) : null;
    }

    public function onSaleBelow(float $euros): array
    {
        $rows = $this->run('SELECT * FROM products WHERE st = ? AND prc_cents < ?', [
            self::ON_SALE,
            (int) round($euros * 100),
        ])->fetchAll();

        return array_map($this->toProduct(...), $rows);
    }

    /** Traduce una fila a un producto. */
    private function toProduct(array $row): Product
    {
        return new Product($row['name'], $row['prc_cents'] / 100, $row['st'] === self::ON_SALE);
    }

    private function run(string $sql, array $values): PDOStatement
    {
        try {
            $query = $this->db->prepare($sql);

            foreach ($values as $index => $value) {
                $query->bindValue($index + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }

            $query->execute();

            return $query;
        } catch (PDOException $error) {
            // Los errores tambien se traducen. El original se guarda para investigar
            throw new CatalogUnavailable('El catalogo no responde', previous: $error);
        }
    }
}
