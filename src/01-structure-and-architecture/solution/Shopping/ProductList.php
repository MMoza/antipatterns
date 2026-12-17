<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Shopping;

/**
 * Lo que un carrito y una lista de deseos tienen en comun, y nada mas.
 */
final class ProductList
{
    /** @var array<string, float> precio de cada producto */
    private array $products = [];

    public function add(string $product, float $price): void
    {
        $this->products[$product] = $price;
    }

    public function remove(string $product): void
    {
        unset($this->products[$product]);
    }

    /** @return array<string, float> */
    public function all(): array
    {
        return $this->products;
    }
}
