<?php

declare(strict_types=1);

namespace AntiPatterns\Deployment\antipattern;

use AntiPatterns\Deployment\Carrier;
use AntiPatterns\Deployment\Mailer;

/**
 * Antipatron #95 - Feature Flags by Commenting Code.
 *
 * Para encender o apagar una funcion se quitan o se ponen comentarios.
 */
class Checkout
{
    public function __construct(
        private Carrier $carrier,
        private Mailer $mailer,
    ) {
    }

    /** @return array{total: float, carrier: string} */
    public function buy(array $order): array
    {
        $total = $order['total'];

        // Descuento nuevo del 10 %. Probar primero con pocos clientes
        // $total *= 0.9;

        // TODO: descomentar cuando el modulo de envios este listo
        // $total += $this->carrier->price();
        $carrier = $this->carrier->assign($order['id']);

        // Desactivado temporalmente por un fallo
        // $this->mailer->sendConfirmation($order['email']);

        return ['total' => $total, 'carrier' => $carrier];
    }
}
