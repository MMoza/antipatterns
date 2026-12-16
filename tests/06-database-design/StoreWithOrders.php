<?php

declare(strict_types=1);

namespace Tests\DatabaseDesign;

use AntiPatterns\Common\Database;
use PDO;

/**
 * Tienda de prueba: 4 clientes, 5 productos y pedidos de 3 lineas. Uno de cada dos esta pagado.
 */
trait StoreWithOrders
{
    private function createStore(int $orders): PDO
    {
        Database::reset();
        $db = Database::getInstance();
        $db->exec('CREATE TABLE customers (id INTEGER PRIMARY KEY, name TEXT)');
        $db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT)');
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer_id INTEGER)');
        $db->exec('CREATE TABLE payments (order_id INTEGER)');
        $db->exec(
            'CREATE TABLE order_lines (
                id INTEGER PRIMARY KEY, order_id INTEGER, product_id INTEGER, quantity INTEGER CHECK (quantity > 0)
            )'
        );
        $db->exec("INSERT INTO customers VALUES (1, 'Ana'), (2, 'Luis'), (3, 'Eva'), (4, 'Juan')");
        $db->exec("INSERT INTO products VALUES (1, 'Taza'), (2, 'Lampara'), (3, 'Sofa'), (4, 'Mesa'), (5, 'Silla')");

        $product = 0;
        for ($id = 1; $id <= $orders; $id++) {
            $db->exec("INSERT INTO orders VALUES ($id, " . (($id - 1) % 4 + 1) . ')');
            if ($id % 2 === 0) {
                $db->exec("INSERT INTO payments VALUES ($id)");
            }
            for ($line = 1; $line <= 3; $line++) {
                $db->exec("INSERT INTO order_lines (order_id, product_id, quantity) VALUES ($id, " . ($product++ % 5 + 1) . ", $line)");
            }
        }

        return $db;
    }

    /** Cinco lineas nuevas. La tercera no es valida si $broken es true. */
    private function newLines(bool $broken = false): array
    {
        return array_map(
            fn(int $id): array => ['product_id' => $id, 'quantity' => $broken && $id === 3 ? 0 : 1],
            range(1, 5),
        );
    }

    private function countLines(PDO $db, int $orderId): int
    {
        return $db->query("SELECT COUNT(*) FROM order_lines WHERE order_id = $orderId")->fetchColumn();
    }
}
