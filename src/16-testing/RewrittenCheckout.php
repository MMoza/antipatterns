<?php

declare(strict_types=1);

namespace AntiPatterns\Testing;

/**
 * La misma compra, escrita de otra forma: suma y resta de unidad en unidad.
 *
 * El cliente paga lo mismo y queda el mismo stock. Un buen test no deberia notar el cambio.
 */
class RewrittenCheckout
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
        $subtotal = 0.0;
        for ($unit = 0; $unit < $units; $unit++) {
            $subtotal += $this->prices->of($productId);
            $this->stock->remove($productId, 1);
        }

        $total = $this->discounts->apply($subtotal, $coupon);
        $this->payments->charge($total);

        return $total;
    }
}
