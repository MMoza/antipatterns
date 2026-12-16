<?php

declare(strict_types=1);

namespace AntiPatterns\DataModeling\solution\ValueObjects;

use InvalidArgumentException;

/**
 * ProductId - Identificador de producto.
 *
 * Tiene su propio tipo: no se puede pasar donde se espera otro identificador.
 */
final readonly class ProductId
{
    public function __construct(
        public int $value,
    ) {
        if ($value <= 0) {
            throw new InvalidArgumentException('ProductId debe ser mayor que cero');
        }
    }
}
