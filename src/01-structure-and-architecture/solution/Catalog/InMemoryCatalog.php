<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Catalog;

/**
 * Otro catalogo, sin base de datos. Sirve para los tests y demuestra que nadie nota el cambio.
 */
final class InMemoryCatalog implements ProductCatalog
{
    /** @param array<string, Product> $products */
    public function __construct(private array $products)
    {
    }

    public function find(string $sku): ?Product
    {
        return $this->products[$sku] ?? null;
    }

    public function onSaleBelow(float $euros): array
    {
        return array_values(array_filter(
            $this->products,
            fn (Product $product): bool => $product->onSale && $product->priceInEuros < $euros,
        ));
    }
}
