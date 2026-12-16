#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Concurrency\AtTheSameTime;
use AntiPatterns\Observability\antipattern\Checkout as OldCheckout;
use AntiPatterns\Observability\LogFile;
use AntiPatterns\Observability\Orders;
use AntiPatterns\Observability\PaymentGateway;
use AntiPatterns\Observability\solution\Checkout;
use AntiPatterns\Observability\solution\Log;

/** De 100 pedidos, el pago falla en el 20, el 50 y el 80. */
const FAILING = [20, 50, 80];

/** @return callable(array): bool */
function checkout(bool $new, LogFile $file, array $failing): callable
{
    $payments = new PaymentGateway(array_map(Orders::card(...), $failing));
    if (!$new) {
        return (new OldCheckout($payments, $file))->buy(...);
    }
    $checkout = new Checkout($payments, new Log($file));

    return fn(array $order): bool => $checkout->buy($order, 'web-' . $order['id']);
}

function show(bool $new): void
{
    $file = new LogFile();
    $buy = checkout($new, $file, [2]);
    AtTheSameTime::run(fn() => $buy(Orders::order(1, 'Ana')), fn() => $buy(Orders::order(2, 'Luis')));
    echo "   Ana y Luis compran a la vez. Final del log:\n";
    foreach (array_slice($file->lines(), -2) as $line) {
        echo "     $line\n";
    }

    $file = new LogFile();
    $buy = checkout($new, $file, FAILING);
    foreach (range(1, 100) as $id) {
        $buy(Orders::order($id));
    }
    echo "   100 compras, 3 pagos fallidos:\n";
    echo '     Lineas en el log          -> ', count($file->lines()), "\n";
    printf("     Tamano                    -> %.1f KB\n", strlen($file->text()) / 1024);
    echo '     Resultados al buscar ', $new ? '"Error"' : 'ERROR  ', ' -> ', count($file->search($new ? '"level":"Error"' : 'ERROR')), "\n";
    echo '     Tarjetas a la vista       -> ', count($file->search('0000 0000')), "\n\n";
}

echo "=== 13 - Observability: Log-and-Pray ===\n\n";

echo "1. ANTES: muchas lineas sueltas\n";
show(new: false);

echo "2. DESPUES: un suceso por linea, con sus datos\n";
show(new: true);

echo "=== Fin del demo ===\n";
