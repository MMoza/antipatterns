<?php

declare(strict_types=1);

namespace AntiPatterns\Testing;

/** El servicio de pagos, que esta fuera de la tienda. */
interface PaymentGateway
{
    public function charge(float $amount): void;
}
