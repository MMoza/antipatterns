<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\domain\boundedcontext\shipping;

/**
 * Un paquete con sus productos, en el idioma de envios.
 */
final readonly class Parcel
{
    /** @param list<array{product: Product, quantity: int}> $items */
    public function __construct(public array $items)
    {
    }

    public function cost(): float
    {
        // Solo cuentan el peso y si algo es fragil: el precio no aparece
        $grams = 0;
        $fragile = false;
        foreach ($this->items as ['product' => $product, 'quantity' => $quantity]) {
            $grams += $product->grams * $quantity;
            $fragile = $fragile || $product->fragile;
        }

        return 4.0 + ceil($grams / 1000) * 1.5 + ($fragile ? 3.0 : 0.0);
    }
}
