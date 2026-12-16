<?php

declare(strict_types=1);

namespace AntiPatterns\Team\solution;

/**
 * Devuelve lo que se pago. No vuelve a calcular el envio.
 */
class Returns
{
    public function refund(array $order): float
    {
        // El pedido guarda lo que costo el envio el dia de la compra
        return $order['products'] + $order['shipping'];
    }
}
