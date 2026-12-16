<?php

declare(strict_types=1);

namespace AntiPatterns\ErrorHandling\solution;

/**
 * ShippingCalculator - Precio del envio.
 *
 * No captura nada: si falta el codigo postal, el TypeError sube
 * hasta CheckoutController y queda registrado.
 */
final class ShippingCalculator
{
    public function cost(string $postalCode): float
    {
        $isIsland = str_starts_with($postalCode, '07') || str_starts_with($postalCode, '35');

        return $isIsland ? 9.95 : 4.95;
    }
}
