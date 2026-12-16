<?php

declare(strict_types=1);

namespace AntiPatterns\Communication\solution;

/**
 * OrderController - Un pedido, tres formas de verlo.
 */
final class OrderController
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly OrderPageView $page,
        private readonly OrderEmailView $email,
    ) {}

    public function page(int $orderId): string
    {
        return $this->page->render($this->orders->find($orderId));
    }

    public function email(int $orderId): string
    {
        return $this->email->render($this->orders->find($orderId));
    }

    /** La app recibe datos, no HTML: el total es un numero. */
    public function app(int $orderId): array
    {
        $order = $this->orders->find($orderId);

        return ['id' => $order->id, 'total' => $order->total()];
    }
}
