<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Shopping;

use LogicException;

/**
 * Antipatron #3 - Inheritance Abuse.
 *
 * Una lista de deseos no es un carrito. Hereda para no repetir add(), remove() y products().
 */
class WishList extends Cart
{
    public function shareText(): string
    {
        return 'Me gustaria: ' . implode(', ', $this->products());
    }

    // #3: hay que anular lo que se hereda y no sirve
    public function checkout(): void
    {
        throw new LogicException('Una lista de deseos no se puede pagar');
    }
}
