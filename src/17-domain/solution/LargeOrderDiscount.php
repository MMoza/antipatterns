<?php

declare(strict_types=1);

namespace AntiPatterns\Domain\solution;

/**
 * Los pedidos grandes salen mas baratos de preparar, y la tienda comparte ese ahorro.
 *
 * Lo decide: el equipo de Ventas.
 */
final class LargeOrderDiscount implements DiscountRule
{
    /** Desde esta cantidad, incluida. */
    public const MINIMUM = 5000.0;

    public const PERCENT = 5;

    public function name(): string
    {
        return 'Pedido grande';
    }

    public function appliesTo(float $subtotal, int $customerId): bool
    {
        return $subtotal >= self::MINIMUM;
    }

    public function percent(): int
    {
        return self::PERCENT;
    }
}
