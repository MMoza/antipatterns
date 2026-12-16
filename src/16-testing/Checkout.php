<?php

declare(strict_types=1);

namespace AntiPatterns\Testing;

/** Una compra: mira el precio, aplica el cupon, resta el stock y cobra. */
class Checkout
{
    public function __construct(
        private PriceList $prices,
        private Discounts $discounts,
        private Stock $stock,
        private PaymentGateway $payments,
    ) {
    }

    public function buy(int $productId, int $units, string $coupon): float
    {
        $price = $this->prices->of($productId);
        $total = $this->discounts->apply($price * $units, $coupon);

        $this->stock->remove($productId, $units);
        $this->payments->charge($total);

        return $total;
    }
}
