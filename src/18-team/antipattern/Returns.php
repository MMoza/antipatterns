<?php

declare(strict_types=1);

namespace AntiPatterns\Team\antipattern;

/**
 * Devuelve el dinero de un pedido, con su envio.
 */
class Returns
{
    public function __construct(private LegacyShipping $legacy)
    {
    }

    public function refund(array $order): float
    {
        // #101: aqui nadie puso el parche de Checkout
        $shipping = $this->legacy->calc($order['kilos'], $order['zone']);

        return $order['products'] + $shipping;
    }
}
