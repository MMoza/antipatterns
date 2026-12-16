<?php

declare(strict_types=1);

namespace AntiPatterns\Performance;

use PDO;

/** Datos inventados: tantos pedidos, productos y precios como se pidan. */
class NightData
{
    public static function create(PDO $db, int $orders, int $products = 0): void
    {
        $db->exec('CREATE TABLE orders (
            id INTEGER PRIMARY KEY,
            customer TEXT,
            address TEXT,
            items TEXT,
            total REAL,
            invoiced INTEGER DEFAULT 0
        )');
        $db->exec('CREATE TABLE invoices (order_id INTEGER PRIMARY KEY, content TEXT)');
        $db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, price REAL)');

        $items = implode("\n", [
            '2 x Lampara de mesa con pantalla de lino: 50,00 euros',
            '1 x Juego de seis tazas de ceramica: 24,00 euros',
            '3 x Cojin de algodon para el sofa: 45,00 euros',
            '1 x Manta de lana de dos metros: 31,00 euros',
        ]);
        $db->prepare("WITH RECURSIVE numbers(n) AS (SELECT 1 UNION ALL SELECT n + 1 FROM numbers WHERE n < CAST(? AS INTEGER))
            INSERT INTO orders (id, customer, address, items, total)
            SELECT n, 'Cliente ' || n, 'Calle Mayor, ' || n, ?, 150.0 FROM numbers")
            ->execute([$orders, $items]);

        if ($products > 0) {
            $db->prepare('WITH RECURSIVE numbers(n) AS (SELECT 1 UNION ALL SELECT n + 1 FROM numbers WHERE n < CAST(? AS INTEGER))
                INSERT INTO products (id, price) SELECT n, 10.0 FROM numbers')
                ->execute([$products]);
        }
    }

    /** Un fichero temporal con el precio nuevo de cada producto: 12.50. */
    public static function priceFile(int $products): string
    {
        $path = tempnam(sys_get_temp_dir(), 'prices');
        $file = fopen($path, 'w');
        for ($id = 1; $id <= $products; $id++) {
            fwrite($file, "$id;12.50\n");
        }
        fclose($file);

        return $path;
    }
}
