#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Common\Database;
use AntiPatterns\Communication\antipattern\OrderPage;
use AntiPatterns\Communication\solution\OrderController;
use AntiPatterns\Communication\solution\OrderEmailView;
use AntiPatterns\Communication\solution\OrderPageView;
use AntiPatterns\Communication\solution\OrderRepository;
use AntiPatterns\Communication\solution\PayOrder;

function createStore(): PDO
{
    Database::reset();
    $db = Database::getInstance();
    $db->exec('CREATE TABLE customers (id INTEGER PRIMARY KEY, name TEXT, points INTEGER)');
    $db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, price REAL)');
    $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer_id INTEGER, status TEXT)');
    $db->exec('CREATE TABLE order_lines (order_id INTEGER, product_id INTEGER, quantity INTEGER)');
    $db->exec("INSERT INTO customers VALUES (1, 'Ana', 0), (2, 'Luis', 0)");
    $db->exec("INSERT INTO products VALUES (1, 'Taza', 10.0), (2, 'Lampara', 25.0), (3, 'Sofa', 1250.0)");
    $db->exec("INSERT INTO orders VALUES (1, 1, 'new'), (2, 2, 'new'), (3, 2, 'new')");
    $db->exec('INSERT INTO order_lines VALUES (1, 1, 3), (1, 2, 1), (2, 3, 1), (3, 1, 1)');

    return $db;
}

function totalIn(string $text): string
{
    preg_match('/([\d.,]+ euros)\D*$/', $text, $matches);

    return $matches[1];
}

function points(PDO $db): int
{
    return $db->query('SELECT points FROM customers WHERE id = 1')->fetchColumn();
}

echo "=== 07 - Communication: Presentation Mixed with Domain ===\n\n";

echo "1. ANTES: la pagina consulta, calcula y guarda\n";
$db = createStore();
$db->exec("UPDATE orders SET status = 'paid' WHERE id = 1");
$page = new OrderPage($db);
echo '   Total en la pagina        -> ', totalIn($page->show(1)), "\n";
echo '   Total en el correo        -> ', totalIn($page->buildEmail(1)), "\n";
echo '   Sofa de 1250 en la app    -> ', $page->getTotalForApp(2), "\n";
$page->show(1);
$page->show(1);
echo '   Puntos tras tres visitas  -> ', points($db), "\n\n";

echo "2. DESPUES: cada parte en su sitio\n";
$db = createStore();
(new PayOrder($db))->pay(1);
$controller = new OrderController(new OrderRepository($db), new OrderPageView(), new OrderEmailView());
echo '   Total en la pagina        -> ', totalIn($controller->page(1)), "\n";
echo '   Total en el correo        -> ', totalIn($controller->email(1)), "\n";
echo '   Sofa de 1250 en la app    -> ', $controller->app(2)['total'], "\n";
$controller->page(1);
$controller->page(1);
echo '   Puntos tras tres visitas  -> ', points($db), "\n\n";

echo "=== Fin del demo ===\n";
