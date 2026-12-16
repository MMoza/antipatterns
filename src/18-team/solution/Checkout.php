<?php

declare(strict_types=1);

namespace AntiPatterns\Team\solution;

/**
 * El fallo se arreglo en su sitio, asi que aqui ya no hace falta ningun parche.
 */
class Checkout
{
    public function __construct(private ShippingRates $rates)
    {
    }

    public function shipping(int $kilos, string $zone): float
    {
        return $this->rates->cost($kilos, $zone);
    }
}
