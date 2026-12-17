<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Warehouse;

use PDO;
use RuntimeException;

/**
 * Antipatron #7 - Hardcoded Infrastructure.
 *
 * Guarda los pedidos de un dia en un archivo. Solo funciona en un servidor concreto.
 */
class OrderExport
{
    public function __construct(private PDO $db)
    {
    }

    public function save(string $day): string
    {
        // #7: en el entorno de pruebas la base de datos se llama shop_test
        $query = $this->db->prepare('SELECT id, total FROM shop_prod.orders WHERE day = ?');
        $query->execute([$day]);

        // #7: esta carpeta solo existe en el servidor
        $folder = '/var/www/shop/exports';

        if (!is_dir($folder)) {
            throw new RuntimeException("No existe la carpeta $folder");
        }

        $file = "$folder/$day.csv";
        file_put_contents($file, implode("\n", array_map(
            fn (array $order): string => "{$order['id']};{$order['total']}",
            $query->fetchAll(),
        )));

        return $file;
    }
}
