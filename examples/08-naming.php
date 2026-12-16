#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Common\Database;
use AntiPatterns\Naming\antipattern\ActionRunner;
use AntiPatterns\Naming\antipattern\OrderPanel as OldOrderPanel;
use AntiPatterns\Naming\solution\OrderController;
use AntiPatterns\Naming\solution\OrderPanel;
use AntiPatterns\Naming\solution\OrderService;

function createStore(): PDO
{
    Database::reset();
    $db = Database::getInstance();
    $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, status TEXT, note TEXT, discount INTEGER)');
    $db->exec('CREATE TABLE invoices (order_id INTEGER)');
    $db->exec('CREATE TABLE action_log (order_id INTEGER, action)');
    $db->exec("INSERT INTO orders VALUES (1, 'new', 'Llamar antes', 0), (2, 'new', 'Llamar antes', 0)");

    return $db;
}

function value(PDO $db, string $sql): string
{
    return (string) $db->query($sql)->fetchColumn();
}

/** Estado del pedido 1 (factura) y del 2 (cupon). */
function report(PDO $db): void
{
    echo '   Facturas enviadas          -> ', value($db, 'SELECT COUNT(*) FROM invoices'), "\n";
    echo '   Sigue el pedido 1?         -> ', value($db, 'SELECT COUNT(*) FROM orders WHERE id = 1') === '1' ? 'si' : 'no, borrado', "\n";
    echo '   Descuento del pedido 2     -> ', value($db, 'SELECT discount FROM orders WHERE id = 2'), " %\n";
    echo '   Nota del pedido 2          -> "', value($db, 'SELECT note FROM orders WHERE id = 2'), "\"\n";
}

echo "=== 08 - Naming: Action Numbers Instead of Names ===\n\n";

echo "1. ANTES: cada accion es un numero\n";
$db = createStore();
$panel = new OldOrderPanel(new ActionRunner($db));
echo '   Boton "Enviar factura"     -> ', $panel->sendInvoice(1), "\n";
echo '   Boton "Aplicar cupon"      -> ', $panel->applyCoupon(2), "\n";
echo '   Boton "Archivar"           -> ', $panel->archive(2), "\n";
report($db);
echo '   Registro                   -> ', value($db, "SELECT GROUP_CONCAT(action, ', ') FROM action_log"), "\n\n";

echo "2. DESPUES: cada accion tiene nombre\n";
$db = createStore();
$panel = new OrderPanel(new OrderService($db));
echo '   Boton "Enviar factura"     -> ', $panel->sendInvoice(1), "\n";
echo '   Boton "Aplicar cupon"      -> ', $panel->applyCoupon(2), "\n";
$controller = new OrderController($db, new OrderService($db));
try {
    $controller->handle('archive', ['id' => 2]);
} catch (InvalidArgumentException $error) {
    echo '   Peticion "archive"         -> ', $error->getMessage(), "\n";
}
report($db);
$controller->handle('delete', ['id' => 1]);
echo '   Registro al borrar         -> ', value($db, "SELECT GROUP_CONCAT(action, ', ') FROM action_log"), "\n\n";

echo "=== Fin del demo ===\n";
