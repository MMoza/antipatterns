#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Domain\antipattern\Cart as OldCart;
use AntiPatterns\Domain\antipattern\Checkout as OldCheckout;
use AntiPatterns\Domain\solution\Cart;
use AntiPatterns\Domain\solution\Checkout;
use AntiPatterns\Domain\solution\Pricing;

$order = ['subtotal' => 5000.0, 'customer_id' => 1];
$agreement = ['subtotal' => 6000.0, 'customer_id' => 42];

echo "=== 17 - Domain: Business Rules by Convention ===\n\n";

echo "1. ANTES: numeros sueltos\n";
$cart = new OldCart();
$checkout = new OldCheckout();
echo '   Pedido de 5000. El carrito dice -> ', $cart->estimate(5000.0), "\n";
echo '   Pedido de 5000. La caja cobra   -> ', $checkout->total($order), "\n";
echo '   Cliente 42, pedido de 6000      -> ', $checkout->total($agreement), "\n\n";

echo "2. DESPUES: reglas con nombre\n";
$pricing = Pricing::ofTheShop();
echo '   Pedido de 5000. El carrito dice -> ', (new Cart($pricing))->estimate(5000.0, 1)->total, "\n";
echo '   Pedido de 5000. La caja cobra   -> ', (new Checkout($pricing))->total($order)->total, "\n";
$price = (new Checkout($pricing))->total($agreement);
echo "   Cliente 42, pedido de 6000      -> {$price->total} (", implode(', ', $price->reasons), ")\n\n";

echo "=== Fin del demo ===\n";
