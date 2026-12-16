<?php

declare(strict_types=1);

namespace AntiPatterns\Domain\solution;

class Cart
{
    public function __construct(private Pricing $pricing)
    {
    }

    public function estimate(float $subtotal, int $customerId): Price
    {
        return $this->pricing->price($subtotal, $customerId);
    }
}
