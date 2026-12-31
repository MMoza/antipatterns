<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\domain\boundedcontext\catalog;

/**
 * El contexto del catalogo: precios y pedidos. No sabe nada de cajas ni de pesos.
 */
final class Catalog
{
    /** @var array<int, Product> */
    private array $products = [];

    public function add(Product $product): void
    {
        $this->products[$product->id] = $product;
    }

    public function product(int $id): Product
    {
        return $this->products[$id];
    }

    /**
     * Lo que el catalogo publica de un pedido: ids y cantidades, sin sus clases.
     *
     * @param array<int, int> $quantities Cantidad por producto
     * @return list<array{product: int, quantity: int}>
     */
    public function orderLines(array $quantities): array
    {
        $lines = [];
        foreach ($quantities as $id => $quantity) {
            $lines[] = ['product' => $this->product($id)->id, 'quantity' => $quantity];
        }

        return $lines;
    }
}
