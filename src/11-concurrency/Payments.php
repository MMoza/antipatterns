<?php

declare(strict_types=1);

namespace AntiPatterns\Concurrency;

/**
 * Payments - Servicio externo de pagos. Tarda en responder.
 */
interface Payments
{
    public function charge(string $customer, float $amount): void;

    public function credit(string $customer, float $amount): void;
}
