<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\application\layered\presentation;

use AntiPatterns\Architecture\application\layered\business\OrderRejected;
use AntiPatterns\Architecture\application\layered\business\OrderService;

/**
 * Capa de presentacion: traduce la peticion y la respuesta. No decide nada del pedido.
 */
final class OrderController
{
    public function __construct(private OrderService $orders)
    {
    }

    /**
     * @param array<string, string> $form Lo que llega del formulario
     * @return array{status: int, body: array<string, mixed>}
     */
    public function store(array $form): array
    {
        // Solo convierte el formulario en datos y se los pasa a la capa de debajo
        try {
            $order = $this->orders->place((int) ($form['product'] ?? 0), (int) ($form['quantity'] ?? 0));
        } catch (OrderRejected $rejected) {
            return ['status' => 422, 'body' => ['error' => $rejected->getMessage()]];
        }

        return ['status' => 201, 'body' => ['order' => $order->id, 'total' => $order->total]];
    }
}
