<?php

declare(strict_types=1);

namespace AntiPatterns\DataModeling\solution\ValueObjects;

use InvalidArgumentException;

/**
 * OrderId - Identificador de pedido.
 *
 * Tiene su propio tipo: no se puede pasar donde se espera otro identificador.
 */
final readonly class OrderId
{
    public function __construct(
        public int $value,
    ) {
        if ($value <= 0) {
            throw new InvalidArgumentException('OrderId debe ser mayor que cero');
        }
    }
}
