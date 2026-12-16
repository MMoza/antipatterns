#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Common\Database;
use AntiPatterns\DataModeling\antipattern\ReturnManager;
use AntiPatterns\DataModeling\solution\ReturnService;
use AntiPatterns\DataModeling\solution\ReturnStatus;
use AntiPatterns\DataModeling\solution\ValueObjects\CalendarDate;
use AntiPatterns\DataModeling\solution\ValueObjects\Money;
use AntiPatterns\DataModeling\solution\ValueObjects\OrderId;
use AntiPatterns\DataModeling\solution\ValueObjects\ProductId;

/** El pedido 7 es de Ana y el 12, de Luis. */
function createStore(): PDO
{
    Database::reset();
    $db = Database::getInstance();
    $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer TEXT, total REAL, delivered_at TEXT)');
    $db->exec('CREATE TABLE order_lines (order_id INTEGER, product_id INTEGER, quantity INTEGER, unit_price REAL)');
    $db->exec('CREATE TABLE returns (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, product_id INTEGER, quantity INTEGER, status INTEGER, requested_at TEXT)');
    $db->exec('CREATE TABLE refunds (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, amount REAL)');
    $db->exec("INSERT INTO orders VALUES (7, 'Ana', 59.98, '2026-03-20'), (12, 'Luis', 25.00, '2026-03-20')");
    $db->exec('INSERT INTO order_lines VALUES (7, 12, 1, 39.99), (7, 15, 1, 19.99), (12, 7, 1, 25.00)');

    return $db;
}

/** Ejecuta la accion y devuelve el nombre del error. */
function errorOf(callable $action): string
{
    try {
        $action();

        return 'ninguno';
    } catch (Throwable $error) {
        return $error::class;
    }
}

echo "=== 03 - Data Modeling: Primitive Obsession ===\n\n";

echo "1. ANTES: todo son int, string y float\n";
$db = createStore();
$returns = new ReturnManager($db);

$returns->requestReturn(12, 7, 1, '2026-04-05');
$owner = $db->query('SELECT o.customer FROM returns r JOIN orders o ON o.id = r.order_id')->fetchColumn();
echo "   Ana devuelve su pedido con los IDs cambiados -> se devuelve el de $owner\n";

$accepted = $returns->isWithinDeadline('2026-03-20', '04/05/2026') ? 'aceptada' : 'rechazada';
echo "   Devolucion del 4 de mayo, 45 dias despues     -> $accepted\n";

$returns->changeStatus(1, 9);
echo "   Estado 9                                      -> {$returns->getStatusLabel(9)}\n";

$returns->refund(7, 39.99);
echo "   Reembolsar 39.99 y 19.99 de 59.98             -> {$returns->refund(7, 19.99)['error']}\n\n";

echo "2. DESPUES: cada concepto tiene su tipo\n";
$returns = new ReturnService(createStore());
$date = CalendarDate::fromString('2026-04-05');

echo '   IDs cambiados                      -> ',
    errorOf(fn() => $returns->requestReturn(new ProductId(12), new OrderId(7), 1, $date)), "\n";
echo '   Fecha 04/05/2026                   -> ', errorOf(fn() => CalendarDate::fromString('04/05/2026')), "\n";
echo '   Estado 9                           -> ', errorOf(fn() => ReturnStatus::from(9)), "\n";

$returns->refund(new OrderId(7), Money::fromAmount(39.99));
$refunded = $returns->refund(new OrderId(7), Money::fromAmount(19.99));
echo "   Reembolsar 39.99 y 19.99 de 59.98  -> {$refunded->amount()} reembolsados\n\n";

echo "=== Fin del demo ===\n";
