<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Catalog;

use PDOException;

class ProductPage
{
    public function __construct(private ProductCatalog $catalog)
    {
    }

    public function show(string $sku): string
    {
        try {
            $row = $this->catalog->find($sku);
        } catch (PDOException) {
            // #6: la pagina tiene que saber que detras hay una base de datos
            return 'El catalogo no esta disponible';
        }

        if ($row === null) {
            return 'No existe ese producto';
        }

        // #6: si la columna cambia de nombre, aqui sale 0 euros
        $price = $row['prc_cents'] / 100;

        // #6: hay que saber que 1 significa "a la venta"
        return $row['st'] === 1 ? "{$row['name']}: $price euros" : "{$row['name']}: no disponible";
    }
}
