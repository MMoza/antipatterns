#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Team\antipattern\Checkout as OldCheckout;
use AntiPatterns\Team\antipattern\LegacyShipping;
use AntiPatterns\Team\antipattern\Returns as OldReturns;
use AntiPatterns\Team\solution\Checkout;
use AntiPatterns\Team\solution\Returns;
use AntiPatterns\Team\solution\ShippingRates;

echo "=== 18 - Team: Fear-Driven Development ===\n\n";

echo "1. ANTES: un parche alrededor de la clase antigua\n";
$legacy = new LegacyShipping();
$checkout = new OldCheckout($legacy);
echo '   12 kilos a las islas, clase antigua -> ', $legacy->calc(12, 'islands'), "\n";
echo '   12 kilos a las islas, con el parche -> ', $checkout->shipping(12, 'islands'), "\n";
echo '   15 kilos a las islas, con el parche -> ', $checkout->shipping(15, 'islands'), " (deberian ser 14)\n";
$order = ['products' => 100.0, 'kilos' => 12, 'zone' => 'islands'];
echo '   Paga 100 + envio                    -> ', 100 + $checkout->shipping(12, 'islands'), "\n";
echo '   Si lo devuelve, recibe              -> ', (new OldReturns($legacy))->refund($order), "\n\n";

echo "2. DESPUES: el fallo, arreglado en su sitio\n";
$checkout = new Checkout(new ShippingRates());
$shipping = $checkout->shipping(12, 'islands');
echo '   12 kilos a las islas                -> ', $shipping, "\n";
echo '   15 kilos a las islas                -> ', $checkout->shipping(15, 'islands'), "\n";
echo '   Paga 100 + envio                    -> ', 100 + $shipping, "\n";
echo '   Si lo devuelve, recibe              -> ', (new Returns())->refund(['products' => 100.0, 'shipping' => $shipping]), "\n\n";

echo "=== Fin del demo ===\n";
