#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Integrations\antipattern\CarrierClient as OldCarrierClient;
use AntiPatterns\Integrations\CarrierSimulator;
use AntiPatterns\Integrations\SimulatedClock;
use AntiPatterns\Integrations\solution\CarrierClient;
use AntiPatterns\Integrations\solution\CircuitBreaker;
use AntiPatterns\Integrations\solution\Retry;

/** Llamadas que recibe el servicio. Esta simulado: no se espera ni se usa la red. */
function measure(int $downUntil, bool $new, callable $action): string
{
    $clock = new SimulatedClock();
    $carrier = new CarrierSimulator($clock, $downUntil);
    $client = $new
        ? new CarrierClient($carrier, new Retry($clock), new CircuitBreaker($clock))
        : new OldCarrierClient($carrier);

    try {
        $action($client);
    } catch (LogicException) {
        return "{$carrier->calls()} llamadas y no para";
    } catch (RuntimeException $error) {
        return "{$carrier->calls()} llamadas. {$error->getMessage()}";
    }

    return "{$carrier->calls()} llamadas";
}

$price = fn($client) => $client->price('28001');
$wrongPostcode = fn($client) => $client->price('2800');
$oneOrder = fn($client) => $client->shipOrder(1);
$twentyOrders = fn($client) => $client->shipAll(range(1, 20));

echo "=== 10 - Integrations: Retry Storm ===\n\n";

foreach (['1. ANTES: reintentar sin control' => false, '2. DESPUES: pocos intentos, con pausas y un corte' => true] as $title => $new) {
    echo "$title\n";
    echo '   Precio, 30 s de caida      -> ', measure(30_000, $new, $price), "\n";
    echo '   Codigo postal mal escrito  -> ', measure(0, $new, $wrongPostcode), "\n";
    echo '   Enviar un pedido, caido    -> ', measure(PHP_INT_MAX, $new, $oneOrder), "\n";
    echo '   Enviar 20 pedidos, caido   -> ', measure(PHP_INT_MAX, $new, $twentyOrders), "\n\n";
}

echo "=== Fin del demo ===\n";
