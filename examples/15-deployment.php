#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Deployment\antipattern\Checkout as OldCheckout;
use AntiPatterns\Deployment\Carrier;
use AntiPatterns\Deployment\Mailer;
use AntiPatterns\Deployment\solution\Checkout;
use AntiPatterns\Deployment\solution\Feature;
use AntiPatterns\Deployment\solution\Features;

function order(int $id): array
{
    return ['id' => $id, 'customer_id' => $id, 'email' => "cliente$id@example.com", 'total' => 50.0];
}

function show(OldCheckout|Checkout $checkout, Mailer $mailer): void
{
    $result = $checkout->buy(order(1));
    echo "   Compra de 50 euros, con envio -> {$result['total']} euros\n";
    echo "   Transportista                 -> {$result['carrier']}\n";
    echo '   Correos enviados              -> ', count($mailer->sent()), "\n";
}

echo "=== 15 - Deployment: Feature Flags by Commenting Code ===\n\n";

echo "1. ANTES: codigo comentado\n";
$mailer = new Mailer();
show(new OldCheckout(new Carrier(), $mailer), $mailer);

echo "\n2. DESPUES: funciones con nombre\n";
$mailer = new Mailer();
$features = Features::fromFile(__DIR__ . '/../src/15-deployment/solution/features.json');
show(new Checkout(new Carrier(), $mailer, $features), $mailer);

$withDiscount = array_filter(range(1, 1000), fn(int $id): bool => $features->isOn(Feature::NewDiscount, $id));
echo '   Descuento al 10 %: lo ven     -> ', count($withDiscount), " de 1000 clientes\n";
echo '   Interruptores que sobran el 1 de febrero de 2027 -> ';
echo implode(', ', array_column(Feature::expired('2027-02-01'), 'value')), "\n\n";

echo "=== Fin del demo ===\n";
