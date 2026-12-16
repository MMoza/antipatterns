<?php

declare(strict_types=1);

namespace AntiPatterns\Communication\solution;

/**
 * OrderLine - Un producto del pedido y su importe.
 */
final readonly class OrderLine
{
    private const DISCOUNT_FROM = 3;

    public function __construct(
        public string $product,
        public int $quantity,
        public float $unitPrice,
    ) {}

    public function hasDiscount(): bool
    {
        return $this->quantity >= self::DISCOUNT_FROM;
    }

    public function amount(): float
    {
        $amount = $this->unitPrice * $this->quantity;

        return round($this->hasDiscount() ? $amount * 0.9 : $amount, 2);
    }
}
