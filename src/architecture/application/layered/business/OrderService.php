<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\application\layered\business;

use AntiPatterns\Architecture\application\layered\data\OrderTable;
use AntiPatterns\Architecture\application\layered\data\ProductTable;

/**
 * Capa de negocio: las reglas de un pedido. No sabe nada de formularios ni de SQL.
 */
final class OrderService
{
    private const TAX = 0.21;

    // Usa la capa de debajo, la de datos, y nunca la de arriba
    public function __construct(private ProductTable $products, private OrderTable $orders)
    {
    }

    public function place(int $productId, int $quantity): PlacedOrder
    {
        // Las reglas del pedido viven aqui, y solo aqui
        if ($quantity < 1) {
            throw new OrderRejected('La cantidad debe ser al menos 1');
        }

        $product = $this->products->find($productId) ?? throw new OrderRejected('El producto no existe');

        if ($product['stock'] < $quantity) {
            throw new OrderRejected('No hay stock suficiente');
        }

        $total = round($product['price'] * $quantity * (1 + self::TAX), 2);

        $this->products->takeFromStock($productId, $quantity);

        return new PlacedOrder($this->orders->insert($productId, $quantity, $total), $total);
    }
}
