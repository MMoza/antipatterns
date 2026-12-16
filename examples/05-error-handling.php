#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Common\Database;
use AntiPatterns\ErrorHandling\antipattern\CheckoutProcessor;
use AntiPatterns\ErrorHandling\solution\CheckoutController;
use AntiPatterns\ErrorHandling\solution\CheckoutService;
use AntiPatterns\ErrorHandling\solution\ConfirmationSender;
use AntiPatterns\ErrorHandling\solution\CouponService;
use AntiPatterns\ErrorHandling\solution\Inventory;
use AntiPatterns\ErrorHandling\solution\ShippingCalculator;
use Tests\ErrorHandling\Doubles;

const TODAY = '2026-10-01';

/** El pedido 2 no tiene codigo postal y el 3 es de un producto agotado. */
function createStore(): PDO
{
    Database::reset();
    $db = Database::getInstance();
    $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, email TEXT, postal_code TEXT, product_id INTEGER, quantity INTEGER, total REAL, status TEXT)');
    $db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, stock INTEGER)');
    $db->exec('CREATE TABLE coupons (code TEXT PRIMARY KEY, percent INTEGER, expires_at TEXT)');
    $db->exec('CREATE TABLE pending_emails (id INTEGER PRIMARY KEY, email TEXT, text TEXT)');
    $db->exec("INSERT INTO products VALUES (1, 'Taza', 5), (2, 'Lampara', 0)");
    $db->exec("INSERT INTO coupons VALUES ('HOLA10', 10, '2026-12-31'), ('VERANO20', 20, '2026-08-31')");
    $db->exec("INSERT INTO orders VALUES
        (1, 'ana@example.com', '28001', 1, 1, 40.0, 'new'),
        (2, 'ana@example.com', NULL, 1, 1, 40.0, 'new'),
        (3, 'ana@example.com', '28001', 2, 1, 40.0, 'new')");

    return $db;
}

function before(int $orderId, ?string $coupon, Doubles $doubles = new Doubles()): string
{
    $result = (new CheckoutProcessor(createStore(), $doubles, $doubles))->checkout($orderId, $coupon, TODAY);
    $charged = array_sum($doubles->charges);

    return ($result['success'] ? 'todo bien' : 'error') . ", cobrado: $charged euros";
}

function after(int $orderId, ?string $coupon, Doubles $doubles = new Doubles()): string
{
    $db = createStore();
    $service = new CheckoutService(
        $db,
        new CouponService($db),
        new ShippingCalculator(),
        new Inventory($db),
        $doubles,
        new ConfirmationSender($db, $doubles, $doubles),
    );
    $response = (new CheckoutController($service, $doubles))->pay($orderId, $coupon, TODAY);
    $logged = count($doubles->errors);

    return "{$response['status']} {$response['message']} (registrados: $logged)";
}

function withFailure(string $failure): Doubles
{
    $doubles = new Doubles();
    $doubles->$failure = true;

    return $doubles;
}

echo "=== 05 - Error Handling: Silent Catch ===\n\n";

foreach (['1. ANTES: cada error se captura y se olvida' => before(...), '2. DESPUES: cada error llega a quien puede resolverlo' => after(...)] as $title => $run) {
    echo "$title\n";
    echo '   Cupon caducado      -> ', $run(1, 'VERANO20'), "\n";
    echo '   Sin codigo postal   -> ', $run(2, null), "\n";
    echo '   Producto agotado    -> ', $run(3, null), "\n";
    echo '   Pago rechazado      -> ', $run(1, null, withFailure('bankRejects')), "\n";
    echo '   Correo caido        -> ', $run(1, null, withFailure('mailFails')), "\n\n";
}

echo "=== Fin del demo ===\n";
