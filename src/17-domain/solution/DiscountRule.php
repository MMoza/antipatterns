<?php

declare(strict_types=1);

namespace AntiPatterns\Domain\solution;

interface DiscountRule
{
    /** El nombre que usan las personas que deciden la regla. */
    public function name(): string;

    public function appliesTo(float $subtotal, int $customerId): bool;

    /** Descuento en tanto por ciento. */
    public function percent(): int;
}
