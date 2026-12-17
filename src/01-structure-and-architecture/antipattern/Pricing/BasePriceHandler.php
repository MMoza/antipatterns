<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Pricing;

/**
 * Lo comun a todos los precios.
 */
abstract class BasePriceHandler
{
    public function handle(float $base): float
    {
        // #5: el descuento lo dice la clase hija, que a su vez llama a setting(), de esta
        $price = $base * (100 - $this->discount()) / 100;

        return Events::fire('price.calculated', $price);
    }

    abstract protected function discount(): int;

    protected function setting(string $name): int
    {
        return Settings::get($name);
    }
}
