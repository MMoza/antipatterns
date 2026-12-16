<?php

declare(strict_types=1);

namespace AntiPatterns\Testing\antipattern;

use AntiPatterns\Testing\Discounts;

/** El cupon DIEZ quita un 10 %. */
class CouponDiscounts implements Discounts
{
    public function apply(float $total, string $coupon): float
    {
        if ($coupon !== 'DIEZ') {
            return $total;
        }

        // Fallo: devuelve lo que se descuenta, no lo que queda por pagar
        return $total * 0.1;
    }
}
