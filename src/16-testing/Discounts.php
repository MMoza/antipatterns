<?php

declare(strict_types=1);

namespace AntiPatterns\Testing;

interface Discounts
{
    /** El total que hay que pagar despues de aplicar el cupon. */
    public function apply(float $total, string $coupon): float;
}
