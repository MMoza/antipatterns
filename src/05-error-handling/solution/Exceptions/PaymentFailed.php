<?php

declare(strict_types=1);

namespace AntiPatterns\ErrorHandling\solution\Exceptions;

use Throwable;

final class PaymentFailed extends CheckoutException
{
    public function __construct(Throwable $cause)
    {
        parent::__construct('El banco ha rechazado el pago. No se ha cobrado nada', previous: $cause);
    }
}
