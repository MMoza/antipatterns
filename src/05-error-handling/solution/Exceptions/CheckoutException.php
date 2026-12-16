<?php

declare(strict_types=1);

namespace AntiPatterns\ErrorHandling\solution\Exceptions;

use RuntimeException;

/**
 * CheckoutException - Problemas que el cliente puede entender y resolver.
 * Su mensaje se puede mostrar en pantalla.
 */
abstract class CheckoutException extends RuntimeException
{
}
