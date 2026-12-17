<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Returns;

/**
 * Cuanto se devuelve y por que. Solo hace cuentas: ni base de datos ni correos.
 */
final readonly class Refund
{
    private const DAMAGE_PERCENT = 20;
    private const PICKUP_COST = 6.0;
    private const FREE_PICKUP_FROM = 100.0;

    private function __construct(
        public float $products,
        public float $damage,
        public float $pickup,
    ) {
    }

    public static function forOrder(array $order, bool $damaged): self
    {
        $products = $order['price'] * $order['quantity'];
        $damage = $damaged ? $products * self::DAMAGE_PERCENT / 100 : 0.0;
        $paysPickup = $order['home_pickup'] && $products - $damage < self::FREE_PICKUP_FROM;

        return new self($products, $damage, $paysPickup ? self::PICKUP_COST : 0.0);
    }

    public function total(): float
    {
        return $this->products - $this->damage - $this->pickup;
    }
}
