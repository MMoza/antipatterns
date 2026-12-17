<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Pricing;

/**
 * Antipatron #5 - High Cognitive Load Architecture.
 *
 * Para saber cuanto paga un cliente Gold hay que leer siete archivos. Este es el primero.
 */
class PriceFacade
{
    public function price(float $base, string $customerType): float
    {
        // #5: aqui no se ve ninguna regla, solo el siguiente salto
        return (new PriceManager())->process(['base' => $base, 'type' => $customerType]);
    }
}
