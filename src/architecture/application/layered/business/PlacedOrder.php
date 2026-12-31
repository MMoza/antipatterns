<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\application\layered\business;

/**
 * Lo que la capa de negocio devuelve a la de presentacion.
 */
final readonly class PlacedOrder
{
    public function __construct(public int $id, public float $total)
    {
    }
}
