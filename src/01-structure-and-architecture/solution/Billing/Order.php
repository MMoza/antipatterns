<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Billing;

/**
 * Un pedido sabe cuanto cuesta. Para ver el total no hace falta una factura.
 */
final readonly class Order
{
    public function __construct(
        public int $id,
        public float $price,
        public int $quantity,
        public int $tax,
    ) {
    }

    public function total(): float
    {
        return round($this->price * $this->quantity * (100 + $this->tax) / 100, 2);
    }
}
