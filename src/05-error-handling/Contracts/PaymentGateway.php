<?php

declare(strict_types=1);

namespace AntiPatterns\ErrorHandling\Contracts;

interface PaymentGateway
{
    /** @throws PaymentRejected si el banco no acepta el cobro */
    public function charge(int $orderId, float $amount): void;
}
