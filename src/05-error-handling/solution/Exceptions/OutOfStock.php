<?php

declare(strict_types=1);

namespace AntiPatterns\ErrorHandling\solution\Exceptions;

final class OutOfStock extends CheckoutException
{
    public function __construct()
    {
        parent::__construct('No quedan unidades de este producto');
    }
}
