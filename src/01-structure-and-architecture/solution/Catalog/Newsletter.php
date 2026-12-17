<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Catalog;

class Newsletter
{
    public function __construct(private ProductCatalog $catalog)
    {
    }

    /** @return list<string> productos a la venta por menos de 20 euros */
    public function offers(): array
    {
        return array_map(
            fn (Product $product): string => "{$product->name} por solo {$product->priceInEuros} euros",
            $this->catalog->onSaleBelow(euros: 20),
        );
    }
}
