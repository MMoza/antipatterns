<?php

declare(strict_types=1);

namespace AntiPatterns\Team\solution;

/**
 * La tarifa de envios: un precio por zona, mas los kilos que pasan del limite.
 */
class ShippingRates
{
    private const ZONE_PRICES = [
        'mainland' => 4.0,
        'islands' => 9.0,
    ];

    private const INCLUDED_KILOS = 10;

    private const PRICE_PER_EXTRA_KILO = 1.0;

    public function cost(int $kilos, string $zone): float
    {
        $extraKilos = max(0, $kilos - self::INCLUDED_KILOS);

        // Los kilos de mas se cobran una sola vez, sea cual sea la zona
        return self::ZONE_PRICES[$zone] + $extraKilos * self::PRICE_PER_EXTRA_KILO;
    }
}
