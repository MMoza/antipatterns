<?php

declare(strict_types=1);

namespace AntiPatterns\Domain\antipattern;

/**
 * El carrito ensena el precio antes de pagar. Tiene su propia copia de la regla.
 */
class Cart
{
    public function estimate(float $subtotal): float
    {
        // #99: aqui es "desde 5000". En Checkout es "mas de 5000"
        if ($subtotal >= 5000) {
            return $subtotal * 0.95;
        }

        return $subtotal;
    }
}
