<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Catalog;

/**
 * Lo que se le puede preguntar al catalogo. No dice donde estan los datos.
 */
interface ProductCatalog
{
    /** @throws CatalogUnavailable */
    public function find(string $sku): ?Product;

    /**
     * Productos a la venta que cuestan menos de esa cantidad.
     *
     * @return list<Product>
     * @throws CatalogUnavailable
     */
    public function onSaleBelow(float $euros): array;
}
