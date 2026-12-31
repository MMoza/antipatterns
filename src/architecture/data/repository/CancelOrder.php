<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\data\repository;

/**
 * Cancelar un pedido. Solo conoce el repositorio, no donde se guardan los pedidos.
 */
final class CancelOrder
{
    public function __construct(private OrderRepository $orders)
    {
    }

    public function __invoke(int $id): Order
    {
        // Pedir, cambiar y guardar: ni una linea de SQL
        $order = $this->orders->get($id);
        $order->cancel();
        $this->orders->save($order);

        return $order;
    }
}
