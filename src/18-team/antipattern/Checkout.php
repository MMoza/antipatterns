<?php

declare(strict_types=1);

namespace AntiPatterns\Team\antipattern;

/**
 * Antipatron #101 - Fear-Driven Development.
 *
 * El fallo esta en LegacyShipping, pero el arreglo se pone aqui, por miedo a tocarla.
 */
class Checkout
{
    public function __construct(private LegacyShipping $legacy)
    {
    }

    public function shipping(int $kilos, string $zone): float
    {
        $cost = $this->legacy->calc($kilos, $zone);

        // #101: un paquete de 12 kilos a las islas pagaba 2 euros de mas.
        // Mejor un if aqui que tocar lo otro
        if ($zone === 'islands' && $kilos > 10) {
            $cost -= 2;
        }

        return $cost;
    }
}
