<?php

declare(strict_types=1);

namespace Tests\Testing\solution;

use AntiPatterns\Testing\PaymentGateway;

/** Ocupa el sitio del servicio de pagos: apunta los cobros y no cobra a nadie. */
class FakePayments implements PaymentGateway
{
    /** @var list<float> */
    public array $charged = [];

    public function charge(float $amount): void
    {
        $this->charged[] = $amount;
    }
}
