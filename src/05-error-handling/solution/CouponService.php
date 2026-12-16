<?php

declare(strict_types=1);

namespace AntiPatterns\ErrorHandling\solution;

use AntiPatterns\ErrorHandling\solution\Exceptions\InvalidCoupon;
use PDO;

/**
 * CouponService - Calcula el descuento de un cupon.
 */
final class CouponService
{
    public function __construct(
        private readonly PDO $db,
    ) {}

    /**
     * Un 0 solo significa "sin cupon". Un cupon malo es un error con nombre.
     *
     * @throws InvalidCoupon
     */
    public function discount(?string $code, float $total, string $today): float
    {
        if ($code === null) {
            return 0.0;
        }

        $stmt = $this->db->prepare('SELECT percent, expires_at FROM coupons WHERE code = :code');
        $stmt->execute(['code' => $code]);
        $coupon = $stmt->fetch();

        if (!$coupon || $coupon['expires_at'] < $today) {
            throw new InvalidCoupon($code);
        }

        return round($total * $coupon['percent'] / 100, 2);
    }
}
