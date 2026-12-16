<?php

declare(strict_types=1);

namespace AntiPatterns\ErrorHandling\solution;

use AntiPatterns\ErrorHandling\Contracts\PaymentGateway;
use AntiPatterns\ErrorHandling\Contracts\PaymentRejected;
use AntiPatterns\ErrorHandling\solution\Exceptions\PaymentFailed;
use PDO;

/**
 * CheckoutService - Pasos de la compra.
 *
 * Si un paso falla, los siguientes no se ejecutan.
 */
final class CheckoutService
{
    public function __construct(
        private readonly PDO $db,
        private readonly CouponService $coupons,
        private readonly ShippingCalculator $shipping,
        private readonly Inventory $inventory,
        private readonly PaymentGateway $payments,
        private readonly ConfirmationSender $confirmation,
    ) {}

    public function checkout(int $orderId, ?string $couponCode, string $today): float
    {
        $order = $this->getOrder($orderId);

        $discount = $this->coupons->discount($couponCode, $order['total'], $today);
        $shipping = $this->shipping->cost($order['postal_code']);
        $total = round($order['total'] - $discount + $shipping, 2);

        $this->inventory->reserve($order['product_id'], $order['quantity']);
        $this->charge($order, $total);
        $this->confirmation->send($order['email'], $total);

        return $total;
    }

    /** Captura el rechazo para devolver el stock, y despues vuelve a avisar. */
    private function charge(array $order, float $total): void
    {
        try {
            $this->payments->charge($order['id'], $total);
        } catch (PaymentRejected $error) {
            $this->inventory->release($order['product_id'], $order['quantity']);

            throw new PaymentFailed($error);
        }

        $this->db->prepare("UPDATE orders SET status = 'paid' WHERE id = :id")
            ->execute(['id' => $order['id']]);
    }

    private function getOrder(int $orderId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute(['id' => $orderId]);

        return $stmt->fetch();
    }
}
