#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Common\Database;
use AntiPatterns\Concurrency\antipattern\Checkout as OldCheckout;
use AntiPatterns\Concurrency\AtTheSameTime;
use AntiPatterns\Concurrency\SlowServices;
use AntiPatterns\Concurrency\solution\Checkout;
use AntiPatterns\Concurrency\solution\StoreSchema;

/** La ultima lampara (1), diez tazas (2) y una tarjeta regalo de 50 euros. */
function createStore(bool $new): PDO
{
    Database::reset();
    $db = Database::getInstance();
    if ($new) {
        StoreSchema::create($db);
    } else {
        $db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, price REAL, stock INTEGER)');
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer TEXT, product_id INTEGER)');
        $db->exec('CREATE TABLE gift_cards (id INTEGER PRIMARY KEY, amount REAL, used INTEGER DEFAULT 0)');
    }
    $db->exec('INSERT INTO products (id, price, stock) VALUES (1, 25.0, 1), (2, 10.0, 10)');
    $db->exec('INSERT INTO gift_cards (id, amount) VALUES (1, 50.0)');

    return $db;
}

function show(bool $new): void
{
    $db = createStore($new);
    $services = new SlowServices();
    $checkout = $new ? new Checkout($db, $services, $services) : new OldCheckout($db, $services, $services);
    $stock = fn(int $id): int => $db->query("SELECT stock FROM products WHERE id = $id")->fetchColumn();

    $sold = AtTheSameTime::run(fn() => $checkout->buy('Ana', 1), fn() => $checkout->buy('Luis', 1));
    echo '   Ventas de la ultima lampara  -> ', count(array_filter($sold)), "\n";
    echo '   Stock de lamparas            -> ', $stock(1), "\n";

    AtTheSameTime::run(fn() => $checkout->buy('Eva', 2), fn() => $checkout->addStock(2, 5));
    echo '   Tazas: 10 - 1 + 5            -> ', $stock(2), "\n";

    AtTheSameTime::run(fn() => $checkout->redeemGiftCard('Juan', 1), fn() => $checkout->redeemGiftCard('Juan', 1));
    echo '   Abonado con la tarjeta de 50 -> ', -$services->charged()['Juan'], " euros\n\n";
}

echo "=== 11 - Concurrency: Check-Then-Act Race Condition ===\n\n";

echo "1. ANTES: comprobar primero y actuar despues\n";
show(new: false);

echo "2. DESPUES: comprobar y actuar a la vez\n";
show(new: true);

echo "=== Fin del demo ===\n";
