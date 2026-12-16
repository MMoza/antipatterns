#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Common\Database;
use AntiPatterns\Security\antipattern\StoreQueries;
use AntiPatterns\Security\solution\CustomerRepository;
use AntiPatterns\Security\solution\OrderRepository;
use AntiPatterns\Security\solution\ProductRepository;
use AntiPatterns\Security\solution\ProductSort;

/** Ana es clienta. Luis es administrador. */
function createStore(callable $hash): PDO
{
    Database::reset();
    $db = Database::getInstance();
    $db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, price REAL)');
    $db->exec('CREATE TABLE customers (id INTEGER PRIMARY KEY, name TEXT, email TEXT, phone TEXT, password TEXT, is_admin INTEGER)');
    $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer_id INTEGER, total REAL)');
    $db->exec("INSERT INTO products VALUES (1, 'Taza', 9.5), (2, 'Camiseta', 19.99)");
    $insert = $db->prepare('INSERT INTO customers VALUES (?, ?, ?, ?, ?, ?)');
    $insert->execute([1, 'Ana', 'ana@example.com', '600000001', $hash('clave-ana'), 0]);
    $insert->execute([2, 'Luis', 'luis@example.com', '600000002', $hash('clave-luis'), 1]);
    $db->exec('INSERT INTO orders VALUES (7, 1, 59.98), (12, 2, 25.0)');

    return $db;
}

function isAdmin(PDO $db): string
{
    return $db->query('SELECT is_admin FROM customers WHERE id = 1')->fetchColumn() ? 'si' : 'no';
}

$search = "nada' UNION SELECT id, email, phone FROM customers --";
$email = "luis@example.com' --";
$phone = "600000001', is_admin = '1";

echo "=== 04 - Security: SQL Injection ===\n\n";

echo "1. ANTES: los datos se pegan en la consulta\n";
$db = createStore(md5(...));
$store = new StoreQueries($db);

echo '   Buscar productos            -> ', implode(', ', array_column($store->searchProducts($search), 'name')), "\n";
echo '   Entrar sin la contrasena    -> ', $store->login($email, 'no la se')['name'], "\n";
echo '   Ana pide un pedido          -> recibe el ', $store->getOrder(1, '0 OR id = 12')['id'], ", de Luis\n";
$store->updatePhone(1, $phone);
echo '   Ana cambia su telefono      -> administradora: ', isAdmin($db), "\n\n";

echo "2. DESPUES: la consulta y los datos viajan por separado\n";
$db = createStore(fn(string $password): string => password_hash($password, PASSWORD_DEFAULT));

echo '   Buscar productos            -> ', count((new ProductRepository($db))->search($search)), " resultados\n";
echo '   Entrar sin la contrasena    -> ', (new CustomerRepository($db))->login($email, 'no la se') ? 'entra' : 'rechazado', "\n";
echo '   Ana pide el pedido de Luis  -> ', (new OrderRepository($db))->find(1, 12) ? 'lo recibe' : 'no existe para ella', "\n";
echo '   Orden desconocido           -> ', ProductSort::fromRequest('otra cosa')->name, "\n";
(new CustomerRepository($db))->updatePhone(1, $phone);
echo '   Ana cambia su telefono      -> administradora: ', isAdmin($db), "\n\n";

echo "=== Fin del demo ===\n";
