<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Pricing;

/**
 * La oferta de verano: 5 euros menos. Se registra al arrancar la aplicacion.
 */
class SummerSale
{
    public static function register(): void
    {
        // #5: cambia el precio desde fuera. Nada en el calculo dice que esto existe
        Events::listen('price.calculated', fn (float $price): float => $price - 5);
    }
}
