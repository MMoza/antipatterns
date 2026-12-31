#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Architecture\domain\boundedcontext\catalog\Catalog;
use AntiPatterns\Architecture\domain\boundedcontext\catalog\Product as CatalogProduct;
use AntiPatterns\Architecture\domain\boundedcontext\shipping\FromCatalog;
use AntiPatterns\Architecture\domain\boundedcontext\shipping\Product as ShippingProduct;

echo "=== Bounded Context: un producto, dos modelos ===\n\n";

$catalog = new Catalog();
$catalog->add(new CatalogProduct(1, 'Mesa', 100.0));
$catalog->add(new CatalogProduct(2, 'Lampara', 40.0));

$shipping = new FromCatalog([
    1 => new ShippingProduct(1, grams: 12000, fragile: false),
    2 => new ShippingProduct(2, grams: 1500, fragile: true),
]);

$lines = $catalog->orderLines([1 => 1, 2 => 2]);
echo 'Catalogo: una mesa a ' . $catalog->product(1)->priceWithTax() . " EUR con IVA\n";
echo 'Envios: el paquete cuesta ' . $shipping->parcel($lines)->cost() . " EUR\n\n";

echo "Para el catalogo un producto tiene precio; para envios, peso. Entre los dos solo viajan ids.\n";
