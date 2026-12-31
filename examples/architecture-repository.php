#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Architecture\data\repository\CancelOrder;
use AntiPatterns\Architecture\data\repository\InMemoryOrderRepository;
use AntiPatterns\Architecture\data\repository\Order;
use AntiPatterns\Architecture\data\repository\OrderRepository;
use AntiPatterns\Architecture\data\repository\SqliteOrderRepository;
use AntiPatterns\Common\Database;

$db = Database::getInstance();
$db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer TEXT, total REAL, status TEXT)');

echo "=== Repository Pattern: el mismo caso de uso con dos almacenes ===\n\n";

/** @var array<string, OrderRepository> $repositories */
$repositories = ['SQLite' => new SqliteOrderRepository($db), 'Memoria' => new InMemoryOrderRepository()];

foreach ($repositories as $name => $orders) {
    $orders->save(new Order(1, 'ana', 120.0));
    $orders->save(new Order(2, 'ana', 50.0));

    (new CancelOrder($orders))(1);

    $pending = array_map(fn (Order $order) => $order->id, $orders->pendingFor('ana'));
    echo "{$name}: pedido 1 {$orders->get(1)->status()}, pendientes de ana: " . implode(', ', $pending) . "\n";
}

echo "\nCancelOrder no cambia: solo conoce el repositorio, no donde se guardan los pedidos.\n";
