<?php

declare(strict_types=1);

namespace AntiPatterns\StateAndCoupling\solution\Orders;

/**
 * El pedido de un cliente. No cambia: cada cambio devuelve un pedido nuevo.
 */
final readonly class Order
{
    /** @param array<string, float> $prices precio de cada producto */
    public function __construct(
        public string $customer,
        private array $prices = [],
        private int $discount = 0,
    ) {
    }

    public function with(string $product, float $price): self
    {
        return new self($this->customer, [...$this->prices, $product => $price], $this->discount);
    }

    public function withCoupon(int $percent): self
    {
        return new self($this->customer, $this->prices, $percent);
    }

    /** Solo calcula. Siempre da lo mismo para el mismo pedido. */
    public function total(): float
    {
        return array_sum($this->prices) * (100 - $this->discount) / 100;
    }

    /** @return list<string> una copia: cambiarla no toca el pedido */
    public function products(): array
    {
        return array_keys($this->prices);
    }

    public function summary(): string
    {
        return "{$this->customer}: {$this->total()} euros";
    }
}
