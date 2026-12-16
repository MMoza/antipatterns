<?php

declare(strict_types=1);

namespace AntiPatterns\Communication\solution;

/**
 * Order - Reglas del pedido. No sabe nada de HTML ni de SQL.
 */
final readonly class Order
{
    private const FREE_SHIPPING_FROM = 50.0;
    private const SHIPPING_COST = 4.95;

    /** @param OrderLine[] $lines */
    public function __construct(
        public int $id,
        public string $customer,
        public array $lines,
    ) {}

    public function subtotal(): float
    {
        return array_sum(array_map(fn(OrderLine $line): float => $line->amount(), $this->lines));
    }

    public function shippingCost(): float
    {
        return $this->subtotal() >= self::FREE_SHIPPING_FROM ? 0.0 : self::SHIPPING_COST;
    }

    public function total(): float
    {
        return round($this->subtotal() + $this->shippingCost(), 2);
    }
}
