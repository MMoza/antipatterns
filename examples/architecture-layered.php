#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Architecture\application\layered\business\OrderService;
use AntiPatterns\Architecture\application\layered\data\OrderTable;
use AntiPatterns\Architecture\application\layered\data\ProductTable;
use AntiPatterns\Architecture\application\layered\presentation\OrderController;
use AntiPatterns\Common\Database;

$db = Database::getInstance();
$db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, price REAL, stock INTEGER)');
$db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, product_id INTEGER, quantity INTEGER, total REAL)');
$db->exec("INSERT INTO products (id, name, price, stock) VALUES (1, 'Mesa', 100, 3)");

// Cada capa recibe la de debajo: datos -> negocio -> presentacion
$controller = new OrderController(new OrderService(new ProductTable($db), new OrderTable($db)));

echo "=== Layered Architecture: un pedido que pasa por tres capas ===\n\n";

$response = $controller->store(['product' => '1', 'quantity' => '2']);
echo "Dos mesas: {$response['status']} " . json_encode($response['body']) . "\n";

$response = $controller->store(['product' => '1', 'quantity' => '5']);
echo "Cinco mesas: {$response['status']} " . json_encode($response['body'], JSON_UNESCAPED_UNICODE) . "\n\n";

echo "La presentacion traduce, el negocio decide y solo la capa de datos sabe SQL.\n";
