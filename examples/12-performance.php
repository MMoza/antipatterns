#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Common\Database;
use AntiPatterns\Performance\antipattern\NightlyJob as OldNightlyJob;
use AntiPatterns\Performance\Memory;
use AntiPatterns\Performance\NightData;
use AntiPatterns\Performance\solution\NightlyJob;

const PRICES = 100_000;

ini_set('memory_limit', '1G');

function createNight(int $orders, int $products = 0): PDO
{
    Database::reset();
    $db = Database::getInstance();
    NightData::create($db, $orders, $products);

    return $db;
}

/** @param class-string $job */
function show(string $job): void
{
    foreach ([1_000, 10_000, 100_000] as $orders) {
        $db = createNight($orders);
        $peak = Memory::peak(fn() => (new $job($db))->createInvoices());
        printf("   %7s pedidos -> %6.1f MB\n", number_format($orders, 0, ',', '.'), $peak);
    }

    $db = createNight(1, PRICES);
    $path = NightData::priceFile(PRICES);
    $peak = Memory::peak(fn() => (new $job($db))->importPrices($path));
    printf("   Fichero de %s precios (%.1f MB) -> %.1f MB\n", number_format(PRICES, 0, ',', '.'), filesize($path) / 1024 / 1024, $peak);
    unlink($path);

    $database = tempnam(sys_get_temp_dir(), 'night');
    $db = new PDO("sqlite:$database");
    NightData::create($db, 150_000);
    $output = Memory::createInvoicesWithLimit($job, $database, '128M');
    echo '   150.000 pedidos y un limite de 128 MB -> ', strtok(str_replace('PHP ', '', $output), "\n"), "\n";
    echo '   Facturas guardadas                    -> ', $db->query('SELECT COUNT(*) FROM invoices')->fetchColumn(), "\n\n";
    unset($db);
    unlink($database);
}

echo "=== 12 - Performance: Batch Processing via Memory Explosion ===\n\n";

echo "1. ANTES: todo en memoria\n";
show(OldNightlyJob::class);

echo "2. DESPUES: en grupos de 500\n";
show(NightlyJob::class);

echo "=== Fin del demo ===\n";
