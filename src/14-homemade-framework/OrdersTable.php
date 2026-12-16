<?php

declare(strict_types=1);

namespace AntiPatterns\HomemadeFramework;

use PDO;

/** Pedidos inventados: dos de la clienta 1 y uno del cliente 2. */
class OrdersTable
{
    public static function create(PDO $db): void
    {
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer_id INTEGER, address TEXT, status TEXT)');
        $db->exec("INSERT INTO orders VALUES
            (1, 1, 'Calle Mayor, 1', 'paid'),
            (2, 2, 'Calle del Rio, 8', 'paid'),
            (3, 1, 'Calle Mayor, 1', 'paid')");
    }

    public static function status(PDO $db, int $orderId): string
    {
        return $db->query("SELECT status FROM orders WHERE id = $orderId")->fetchColumn();
    }
}
