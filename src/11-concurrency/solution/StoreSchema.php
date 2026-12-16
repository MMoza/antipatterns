<?php

declare(strict_types=1);

namespace AntiPatterns\Concurrency\solution;

use PDO;

/**
 * StoreSchema - Las tablas tambien protegen los datos.
 */
final class StoreSchema
{
    public static function create(PDO $db): void
    {
        // Ultima defensa: ningun codigo puede dejar el stock por debajo de cero
        $db->exec(
            'CREATE TABLE products (
                id INTEGER PRIMARY KEY,
                price REAL NOT NULL,
                stock INTEGER NOT NULL CHECK (stock >= 0)
            )'
        );
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer TEXT NOT NULL, product_id INTEGER NOT NULL)');
        $db->exec('CREATE TABLE gift_cards (id INTEGER PRIMARY KEY, amount REAL NOT NULL, used INTEGER NOT NULL DEFAULT 0)');
    }
}
