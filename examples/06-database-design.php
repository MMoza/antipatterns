#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Common\Database;
use AntiPatterns\Common\QueryCounter;
use AntiPatterns\DatabaseDesign\antipattern\OrderList as OldOrderList;
use AntiPatterns\DatabaseDesign\solution\OrderLineRepository;
use AntiPatterns\DatabaseDesign\solution\OrderList;

/** 5 productos y pedidos de 3 lineas. Uno de cada dos esta pagado. */
function createStore(int $orders): PDO
{
    Database::reset();
    $db = Database::getInstance();
    $db->exec('CREATE TABLE customers (id INTEGER PRIMARY KEY, name TEXT)');
    $db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT)');
    $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer_id INTEGER)');
    $db->exec('CREATE TABLE payments (order_id INTEGER)');
    $db->exec('CREATE TABLE order_lines (id INTEGER PRIMARY KEY, order_id INTEGER, product_id INTEGER, quantity INTEGER CHECK (quantity > 0))');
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

/** Cuantas consultas hace una accion. */
function measure(int $orders, callable $action): int
{
    $db = createStore($orders);
    $counter = new QueryCounter($db);
    $action($db);

    return $counter->count();
}

/** Guarda cinco lineas, con un error en la tercera, y devuelve cuantas quedan. */
function linesAfterFailure(callable $save): int
{
    $db = createStore(0);
    $lines = array_map(fn(int $id): array => ['product_id' => $id, 'quantity' => $id === 3 ? 0 : 1], range(1, 5));
    try {
        $save($db, $lines);
    } catch (PDOException) {
        // La tercera linea no es valida
    }

    return $db->query('SELECT COUNT(*) FROM order_lines')->fetchColumn();
}

$new = fn(PDO $db): OrderList => new OrderList($db, new OrderLineRepository($db));

echo "=== 06 - Database Design: N+1 Query Patterns in Loops ===\n\n";

echo "1. ANTES: consultas dentro de un bucle\n";
echo '   Listar 20 pedidos          -> ', measure(20, fn(PDO $db) => (new OldOrderList($db))->recent(20)), " consultas\n";
echo '   Listar 100 pedidos         -> ', measure(100, fn(PDO $db) => (new OldOrderList($db))->recent(100)), " consultas\n";
echo '   Buscar los no pagados      -> ', measure(20, fn(PDO $db) => (new OldOrderList($db))->unpaid()), " consultas\n";
echo '   Lineas tras un fallo       -> ', linesAfterFailure(fn(PDO $db, array $lines) => (new OldOrderList($db))->saveLines(1, $lines)), " de 5\n\n";

echo "2. DESPUES: una consulta para todo el grupo\n";
echo '   Listar 20 pedidos          -> ', measure(20, fn(PDO $db) => $new($db)->recent(20)), " consultas\n";
echo '   Listar 100 pedidos         -> ', measure(100, fn(PDO $db) => $new($db)->recent(100)), " consultas\n";
echo '   Buscar los no pagados      -> ', measure(20, fn(PDO $db) => $new($db)->unpaid()), " consulta\n";
echo '   Lineas tras un fallo       -> ', linesAfterFailure(fn(PDO $db, array $lines) => (new OrderLineRepository($db))->saveAll(1, $lines)), " de 5\n\n";

echo "=== Fin del demo ===\n";
