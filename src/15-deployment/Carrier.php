<?php

declare(strict_types=1);

namespace AntiPatterns\Deployment;

/** Transportista inventado: cada envio cuesta 5 euros. */
class Carrier
{
    public function price(): float
    {
        return 5.0;
    }

    public function assign(int $orderId): string
    {
        return "Envio del pedido $orderId";
    }
}
