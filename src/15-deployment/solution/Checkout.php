<?php

declare(strict_types=1);

namespace AntiPatterns\Deployment\solution;

use AntiPatterns\Deployment\Carrier;
use AntiPatterns\Deployment\Mailer;

/**
 * La misma compra. Lo que esta apagado sigue siendo codigo: el editor y los tests lo revisan.
 */
class Checkout
{
    public function __construct(
        private Carrier $carrier,
        private Mailer $mailer,
        private Features $features,
    ) {
    }

    /** @return array{total: float, carrier: ?string} */
    public function buy(array $order): array
    {
        $customerId = $order['customer_id'];
        $total = $order['total'];
        $carrier = null;

        if ($this->features->isOn(Feature::NewDiscount, $customerId)) {
            $total *= 0.9;
        }

        // El precio y el transportista se encienden juntos
        if ($this->features->isOn(Feature::Shipping, $customerId)) {
            $total += $this->carrier->price();
            $carrier = $this->carrier->assign($order['id']);
        }

        if ($this->features->isOn(Feature::ConfirmationEmail, $customerId)) {
            $this->mailer->confirmOrder($order['email'], $order['id']);
        }

        return ['total' => $total, 'carrier' => $carrier];
    }
}
