#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Maintainability\antipattern;
use AntiPatterns\Maintainability\solution;

$order = [
    'id' => 7,
    'name' => 'Ana',
    'street' => 'Calle del Mar 3',
    'postal_code' => '07001',
    'city' => 'Palma',
    'weight' => 1.2,
    'width' => 20.0,
    'height' => 10.0,
    'length' => 30.0,
];

function show(string $title, array $shipment): void
{
    echo "   $title -> {$shipment['price']} euros\n";
    foreach (array_slice(explode("\n", $shipment['label']), 1) as $line) {
        echo "      $line\n";
    }
}

$store = new solution\Address('Tienda Atlas', 'Calle Mayor 1', '28013', 'Madrid');
$desks = [
    '1. ANTES: 18 parametros en orden' => new antipattern\OrderDesk(new antipattern\ShipmentService()),
    '2. DESPUES: datos agrupados y con nombre' => new solution\OrderDesk(new solution\ShipmentService(), $store),
];

echo "=== 09 - Maintainability: Long Parameter List ===\n\n";

foreach ($desks as $title => $desk) {
    echo "$title\n";
    show('Pedido normal', $desk->shipOrder($order));
    show('Recambio', $desk->shipReplacement($order));
    show('Regalo', $desk->shipGift($order));
    show('Con nota', $desk->shipWithNote($order, 'Dejar en porteria'));
    echo "\n";
}

echo "=== Fin del demo ===\n";
