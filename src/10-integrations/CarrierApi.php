<?php

declare(strict_types=1);

namespace AntiPatterns\Integrations;

/**
 * CarrierApi - El servicio externo de la empresa de transporte.
 */
interface CarrierApi
{
    /** @throws CarrierError */
    public function price(string $postcode): float;

    /**
     * La etiqueta se identifica por el pedido: pedirla dos veces no crea otra.
     *
     * @throws CarrierError
     */
    public function label(int $orderId): string;
}
