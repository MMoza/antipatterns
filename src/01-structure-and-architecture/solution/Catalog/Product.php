<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Catalog;

/**
 * Un producto, con las palabras de la tienda. Sin centimos, columnas ni codigos.
 */
final readonly class Product
{
    public function __construct(
        public string $name,
        public float $priceInEuros,
        public bool $onSale,
    ) {
    }
}
