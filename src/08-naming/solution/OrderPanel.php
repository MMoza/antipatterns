<?php

declare(strict_types=1);

namespace AntiPatterns\Naming\solution;

/**
 * OrderPanel - Los botones llaman a cada accion por su nombre.
 */
final class OrderPanel
{
    public function __construct(
        private readonly OrderService $orders,
    ) {}

    public function sendInvoice(int $orderId): string
    {
        $this->orders->sendInvoice($orderId);

        return 'Hecho';
    }

    public function applyCoupon(int $orderId): string
    {
        $this->orders->applyCoupon($orderId, percent: 10);

        return 'Hecho';
    }
}
