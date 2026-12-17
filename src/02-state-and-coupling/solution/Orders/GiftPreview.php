<?php

declare(strict_types=1);

namespace AntiPatterns\StateAndCoupling\solution\Orders;

/**
 * Ensena como quedaria el pedido envuelto para regalo, sin tocarlo.
 */
class GiftPreview
{
    public function show(Order $order): string
    {
        return implode(', ', [...$order->products(), 'Papel de regalo']);
    }
}
