<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Catalog;

class ProductPage
{
    public function __construct(private ProductCatalog $catalog)
    {
    }

    public function show(string $sku): string
    {
        try {
            $product = $this->catalog->find($sku);
        } catch (CatalogUnavailable) {
            return 'El catalogo no esta disponible';
        }

        if ($product === null) {
            return 'No existe ese producto';
        }

        return $product->onSale
            ? "{$product->name}: {$product->priceInEuros} euros"
            : "{$product->name}: no disponible";
    }
}
