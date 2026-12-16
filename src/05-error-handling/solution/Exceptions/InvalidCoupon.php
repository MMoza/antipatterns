<?php

declare(strict_types=1);

namespace AntiPatterns\ErrorHandling\solution\Exceptions;

final class InvalidCoupon extends CheckoutException
{
    public function __construct(string $code)
    {
        parent::__construct("El cupon $code no existe o ha caducado");
    }
}
