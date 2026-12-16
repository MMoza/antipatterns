<?php

declare(strict_types=1);

namespace AntiPatterns\Domain\solution;

/**
 * La caja ya no conoce ninguna regla: pregunta el precio, igual que el carrito.
 */
class Checkout
{
    /** Los paquetes de mas de 5 kilos cuestan mas. */
    private const HEAVY_PACKAGE_GRAMS = 5000;

    public function __construct(private Pricing $pricing)
    {
    }

    public function total(array $order): Price
    {
        return $this->pricing->price($order['subtotal'], $order['customer_id']);
    }

    public function shipping(int $weight): float
    {
        return $weight > self::HEAVY_PACKAGE_GRAMS ? 12.0 : 5.0;
    }
}
