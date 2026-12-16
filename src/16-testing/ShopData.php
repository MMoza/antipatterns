<?php

declare(strict_types=1);

namespace AntiPatterns\Testing;

use AntiPatterns\Common\Database;
use PDO;

/** Una base de datos nueva en memoria con un producto: lampara, 25 euros, 10 unidades. */
class ShopData
{
    public static function create(): PDO
    {
        Database::reset();
        $db = Database::getInstance();
        $db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, price REAL, stock INTEGER)');
        $db->exec("INSERT INTO products VALUES (1, 'Lampara', 25.0, 10)");

        return $db;
    }
}
