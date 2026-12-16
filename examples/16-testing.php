#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Testing\antipattern\CouponDiscounts as BrokenCoupon;
use AntiPatterns\Testing\Checkout;
use AntiPatterns\Testing\Experiment;
use AntiPatterns\Testing\PaymentGateway;
use AntiPatterns\Testing\PriceList;
use AntiPatterns\Testing\ShopData;
use AntiPatterns\Testing\solution\CouponDiscounts;
use AntiPatterns\Testing\Stock;

function purchase(BrokenCoupon|CouponDiscounts $coupon): float
{
    $db = ShopData::create();
    $payments = new class implements PaymentGateway {
        public function charge(float $amount): void
        {
        }
    };

    return (new Checkout(new PriceList($db), $coupon, new Stock($db), $payments))->buy(1, 2, 'DIEZ');
}

/** @param array<string, string> $changes */
function color(string $side, array $changes = []): string
{
    return Experiment::passes($side, $changes) ? 'verde' : 'ROJO';
}

echo "=== 16 - Testing: Mock Everything Syndrome ===\n\n";

echo "Dos lamparas de 25 euros con un cupon del 10 %: hay que cobrar 45 euros\n\n";

echo "1. ANTES: todo es de mentira\n";
echo '   La tienda cobra                      -> ', purchase(new BrokenCoupon()), " euros\n";
echo '   El test                              -> ', color('antipattern'), "\n";
echo '   Otro codigo con el mismo resultado   -> ', color('antipattern', Experiment::REWRITTEN_CHECKOUT), "\n\n";

echo "2. DESPUES: piezas de verdad\n";
echo '   El test, con el cupon roto           -> ', color('solution', Experiment::BROKEN_COUPON), "\n";
echo '   El test, con el cupon corregido      -> ', color('solution'), "\n";
echo '   La tienda cobra                      -> ', purchase(new CouponDiscounts()), " euros\n";
echo '   Otro codigo con el mismo resultado   -> ', color('solution', Experiment::REWRITTEN_CHECKOUT), "\n\n";

echo "=== Fin del demo ===\n";
