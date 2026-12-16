<?php

declare(strict_types=1);

namespace AntiPatterns\DataModeling\solution\ValueObjects;

use InvalidArgumentException;

/**
 * ReturnId - Identificador de devolucion.
 *
 * Tiene su propio tipo: no se puede pasar donde se espera otro identificador.
 */
final readonly class ReturnId
{
    public function __construct(
        public int $value,
    ) {
        if ($value <= 0) {
            throw new InvalidArgumentException('ReturnId debe ser mayor que cero');
        }
    }
}
