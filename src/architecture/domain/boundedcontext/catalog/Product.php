<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\domain\boundedcontext\catalog;

/**
 * Un producto para el catalogo: lo que se vende. Aqui no importa cuanto pesa.
 */
final readonly class Product
{
    public function __construct(public int $id, public string $name, public float $price)
    {
    }

    public function priceWithTax(): float
    {
        return round($this->price * 1.21, 2);
    }
}
