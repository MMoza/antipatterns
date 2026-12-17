<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Warehouse;

use PDO;
use RuntimeException;

/**
 * Guarda los pedidos de un dia en un archivo, en la carpeta que le digan.
 */
class OrderExport
{
    public function __construct(private PDO $db, private string $folder)
    {
    }

    public function save(string $day): string
    {
        // La conexion ya sabe a que base de datos apunta
        $query = $this->db->prepare('SELECT id, total FROM orders WHERE day = ?');
        $query->execute([$day]);

        if (!is_dir($this->folder)) {
            throw new RuntimeException("No existe la carpeta {$this->folder}");
        }

        $file = "{$this->folder}/$day.csv";
        file_put_contents($file, implode("\n", array_map(
            fn (array $order): string => "{$order['id']};{$order['total']}",
            $query->fetchAll(),
        )));

        return $file;
    }
}
